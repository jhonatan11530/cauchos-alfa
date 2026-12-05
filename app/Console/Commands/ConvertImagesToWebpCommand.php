<?php

namespace App\Console\Commands;

use App\Models\Catalog;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\WebpImageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ConvertImagesToWebpCommand extends Command
{
    protected $signature = 'images:convert-webp
                            {--quality=75 : Calidad WebP (1-100)}
                            {--dry-run : Simula la conversión sin modificar archivos ni base de datos}';

    protected $description = 'Convierte imágenes existentes de productos, flyers y logos de catálogos a formato WebP y actualiza las rutas en la base de datos.';

    public function handle(WebpImageService $webpService): int
    {
        $quality = max(1, min(100, (int) $this->option('quality')));
        $dryRun = (bool) $this->option('dry-run');

        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            $this->error('La extensión PHP GD con soporte WebP no está habilitada.');

            return self::FAILURE;
        }

        $stats = [
            'converted' => 0,
            'skipped' => 0,
            'missing' => 0,
            'failed' => 0,
        ];

        $this->info(($dryRun ? '[DRY-RUN] ' : '')."Iniciando conversión a WebP (calidad: {$quality}%)...");

        // 1. Productos: image_path y flyer_path
        Product::query()
            ->where(function ($q) {
                $q->whereNotNull('image_path')->orWhereNotNull('flyer_path');
            })
            ->chunkById(100, function ($products) use ($webpService, $quality, $dryRun, &$stats) {
                foreach ($products as $product) {
                    $updates = [];

                    foreach (['image_path', 'flyer_path'] as $column) {
                        $currentPath = $product->{$column};
                        if (empty($currentPath)) {
                            continue;
                        }

                        $newPath = $this->processRecordPath($webpService, $currentPath, $quality, $dryRun, $stats);
                        if ($newPath !== null && $newPath !== $currentPath) {
                            $updates[$column] = $newPath;
                        }
                    }

                    if (! $dryRun && ! empty($updates)) {
                        DB::transaction(function () use ($product, $updates) {
                            $product->update($updates);
                        });
                    }
                }
            });

        // 2. Galería de productos: product_images.path
        ProductImage::query()
            ->whereNotNull('path')
            ->chunkById(100, function ($images) use ($webpService, $quality, $dryRun, &$stats) {
                foreach ($images as $image) {
                    $currentPath = $image->path;
                    $newPath = $this->processRecordPath($webpService, $currentPath, $quality, $dryRun, $stats);

                    if (! $dryRun && $newPath !== null && $newPath !== $currentPath) {
                        DB::transaction(function () use ($image, $newPath) {
                            $image->update(['path' => $newPath]);
                        });
                    }
                }
            });

        // 3. Logos de catálogos: catalogs.logo_path
        Catalog::query()
            ->whereNotNull('logo_path')
            ->chunkById(100, function ($catalogs) use ($webpService, $quality, $dryRun, &$stats) {
                foreach ($catalogs as $catalog) {
                    $currentPath = $catalog->logo_path;
                    $newPath = $this->processRecordPath($webpService, $currentPath, $quality, $dryRun, $stats);

                    if (! $dryRun && $newPath !== null && $newPath !== $currentPath) {
                        DB::transaction(function () use ($catalog, $newPath) {
                            $catalog->update(['logo_path' => $newPath]);
                        });
                    }
                }
            });

        // 4. Archivos restantes en disco dentro de los directorios de productos y catálogos
        foreach (['products', 'products/flyers', 'catalogs'] as $directory) {
            if (! Storage::disk('public')->exists($directory)) {
                continue;
            }

            foreach (Storage::disk('public')->files($directory) as $diskFile) {
                $ext = strtolower(pathinfo($diskFile, PATHINFO_EXTENSION));
                if (in_array($ext, ['webp', 'gitignore'], true) || str_starts_with(basename($diskFile), '.')) {
                    continue;
                }

                if (! in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'bmp'], true)) {
                    continue;
                }

                if ($dryRun) {
                    $this->line("[DRY-RUN] Archivo suelto convertible en storage: {$diskFile}");
                    $stats['converted']++;
                    continue;
                }

                $converted = $webpService->convertStoredImageToWebp($diskFile, $quality, 'public');
                if ($converted !== null) {
                    $this->line("Archivo en storage convertido: {$diskFile} -> {$converted}");
                    $stats['converted']++;
                } else {
                    $this->warn("No se pudo convertir archivo en storage: {$diskFile}");
                    $stats['failed']++;
                }
            }
        }

        $this->newLine();
        $this->info("Resumen: {$stats['converted']} convertidas, {$stats['skipped']} ya en WebP, {$stats['missing']} faltantes, {$stats['failed']} fallidas.");

        return $stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    protected function processRecordPath(
        WebpImageService $webpService,
        string $rawPath,
        int $quality,
        bool $dryRun,
        array &$stats
    ): ?string {
        $cleanPath = $webpService->normalizeRelativePath($rawPath);
        if ($cleanPath === null) {
            $stats['skipped']++;

            return null;
        }

        if (! Storage::disk('public')->exists($cleanPath)) {
            $this->warn("Archivo no encontrado en storage: {$cleanPath}");
            $stats['missing']++;

            return null;
        }

        $ext = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));
        if ($ext === 'webp') {
            $stats['skipped']++;

            return $cleanPath;
        }

        if ($dryRun) {
            $this->line("[DRY-RUN] Convertirá: {$cleanPath}");
            $stats['converted']++;

            return null;
        }

        $newPath = $webpService->convertStoredImageToWebp($cleanPath, $quality, 'public');
        if ($newPath === null) {
            $this->warn("Error al convertir: {$cleanPath}");
            $stats['failed']++;

            return null;
        }

        $this->line("Convertido: {$cleanPath} -> {$newPath}");
        $stats['converted']++;

        return $newPath;
    }
}
