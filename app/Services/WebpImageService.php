<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WebpImageService
{
    public const DEFAULT_QUALITY = 75;

    /**
     * Almacena un archivo de imagen subido convirtiéndolo a formato WebP con la calidad indicada.
     * Si GD no está disponible o el archivo no es decodificable (ej. archivos ficticios en pruebas),
     * conserva el almacenamiento estándar como respaldo seguro.
     */
    public function storeAsWebp(
        UploadedFile $file,
        string $directory,
        int $quality = self::DEFAULT_QUALITY,
        string $disk = 'public'
    ): string {
        $directory = trim($directory, '/');
        $realPath = $file->getRealPath();

        if (! $this->supportsWebpEncoding() || ! $realPath || ! is_readable($realPath)) {
            return $file->store($directory, $disk);
        }

        $bytes = @file_get_contents($realPath);
        if ($bytes === false || $bytes === '') {
            return $file->store($directory, $disk);
        }

        $webpBytes = $this->encodeBytesToWebp($bytes, $realPath, $quality);
        if ($webpBytes === null) {
            return $file->store($directory, $disk);
        }

        $relativePath = ($directory !== '' ? $directory.'/' : '').Str::random(40).'.webp';
        Storage::disk($disk)->put($relativePath, $webpBytes);

        return $relativePath;
    }

    /**
     * Convierte una imagen ya almacenada en el disco a formato WebP y elimina el archivo original.
     * Devuelve la nueva ruta relativa (.webp), la ruta original si ya era WebP, o null si falló/no existe.
     */
    public function convertStoredImageToWebp(
        ?string $relativePath,
        int $quality = self::DEFAULT_QUALITY,
        string $disk = 'public'
    ): ?string {
        $cleanPath = $this->normalizeRelativePath($relativePath);
        if ($cleanPath === null || ! Storage::disk($disk)->exists($cleanPath)) {
            return null;
        }

        $extension = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));
        if ($extension === 'webp') {
            return $cleanPath;
        }

        if (! $this->supportsWebpEncoding()) {
            return null;
        }

        $bytes = Storage::disk($disk)->get($cleanPath);
        if ($bytes === '' || $bytes === null) {
            return null;
        }

        $localFullPath = null;
        try {
            $localFullPath = Storage::disk($disk)->path($cleanPath);
        } catch (\Throwable $e) {
            $localFullPath = null;
        }

        $webpBytes = $this->encodeBytesToWebp($bytes, $localFullPath, $quality);
        if ($webpBytes === null) {
            return null;
        }

        $dir = pathinfo($cleanPath, PATHINFO_DIRNAME);
        $baseName = pathinfo($cleanPath, PATHINFO_FILENAME);
        $prefix = ($dir !== '.' && $dir !== '') ? $dir.'/' : '';
        $newRelativePath = $prefix.$baseName.'.webp';

        if ($newRelativePath !== $cleanPath && Storage::disk($disk)->exists($newRelativePath)) {
            $newRelativePath = $prefix.$baseName.'_'.Str::random(6).'.webp';
        }

        Storage::disk($disk)->put($newRelativePath, $webpBytes);

        if (! Storage::disk($disk)->exists($newRelativePath) || Storage::disk($disk)->size($newRelativePath) <= 0) {
            return null;
        }

        if ($newRelativePath !== $cleanPath) {
            Storage::disk($disk)->delete($cleanPath);
        }

        return $newRelativePath;
    }

    /**
     * Convierte una ruta local (incluyendo archivos .webp reales) en un Data URI compatible con DomPDF.
     */
    public function toDompdfDataUri(?string $relativePath): ?string
    {
        $fullPath = $this->resolveLocalImagePath($relativePath);
        if (! $fullPath) {
            return null;
        }

        $content = @file_get_contents($fullPath);
        if ($content === false || $content === '') {
            return null;
        }

        $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mime = @mime_content_type($fullPath) ?: '';

        if ($extension === 'webp' || str_contains($mime, 'webp')) {
            return $this->convertWebpFileToPngDataUri($fullPath, $content);
        }

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        if (! in_array($extension, $allowedExtensions, true) && ! str_starts_with($mime, 'image/')) {
            return null;
        }

        $resolvedMime = $mime ?: ($extension === 'png' ? 'image/png' : ($extension === 'gif' ? 'image/gif' : 'image/jpeg'));

        return 'data:'.$resolvedMime.';base64,'.base64_encode($content);
    }

    public function normalizeRelativePath(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
            return null;
        }

        $clean = preg_replace('#^(public/|storage/)+#', '', ltrim($path, '/'));

        return $clean !== '' ? $clean : null;
    }

    public function resolveLocalImagePath(?string $relativePath): ?string
    {
        $cleanPath = $this->normalizeRelativePath($relativePath);
        if (! $cleanPath) {
            return null;
        }

        $fullPath = Storage::disk('public')->path($cleanPath);
        if (! file_exists($fullPath) || ! is_readable($fullPath)) {
            $fullPath = public_path('storage/'.$cleanPath);
        }

        return (file_exists($fullPath) && is_readable($fullPath)) ? $fullPath : null;
    }

    protected function supportsWebpEncoding(): bool
    {
        return extension_loaded('gd')
            && function_exists('imagewebp')
            && function_exists('imagecreatefromstring');
    }

    protected function encodeBytesToWebp(string $bytes, ?string $filePath = null, int $quality = self::DEFAULT_QUALITY): ?string
    {
        $quality = max(1, min(100, $quality));

        set_error_handler(static fn (): bool => true);
        try {
            $gdImage = @imagecreatefromstring($bytes);
            if ($gdImage === false && $filePath && is_readable($filePath) && $this->hasValidWebpHeader($bytes) && function_exists('imagecreatefromwebp')) {
                $gdImage = @imagecreatefromwebp($filePath);
            }
        } catch (\Throwable $e) {
            $gdImage = false;
        } finally {
            restore_error_handler();
        }

        if (! $gdImage) {
            return null;
        }

        try {
            $gdImage = $this->applyExifOrientation($gdImage, $filePath);

            if (function_exists('imageistruecolor') && ! imageistruecolor($gdImage)) {
                imagepalettetotruecolor($gdImage);
            }

            imagealphablending($gdImage, true);
            imagesavealpha($gdImage, true);

            ob_start();
            $encoded = @imagewebp($gdImage, null, $quality);
            $webpBytes = ob_get_clean();

            if (! $encoded || $webpBytes === false || $webpBytes === '') {
                return null;
            }

            return $webpBytes;
        } finally {
            imagedestroy($gdImage);
        }
    }

    protected function applyExifOrientation(\GdImage $gdImage, ?string $filePath): \GdImage
    {
        if (! $filePath || ! is_readable($filePath) || ! function_exists('exif_read_data')) {
            return $gdImage;
        }

        $exif = @exif_read_data($filePath);
        $orientation = is_array($exif) ? ($exif['Orientation'] ?? null) : null;

        return match ($orientation) {
            3 => imagerotate($gdImage, 180, 0) ?: $gdImage,
            6 => imagerotate($gdImage, -90, 0) ?: $gdImage,
            8 => imagerotate($gdImage, 90, 0) ?: $gdImage,
            default => $gdImage,
        };
    }

    protected function hasValidWebpHeader(string $bytes): bool
    {
        return strlen($bytes) >= 12
            && substr($bytes, 0, 4) === 'RIFF'
            && substr($bytes, 8, 4) === 'WEBP';
    }

    protected function convertWebpFileToPngDataUri(string $fullPath, string $content): ?string
    {
        if (! extension_loaded('gd') || ! function_exists('imagepng') || ! $this->hasValidWebpHeader($content)) {
            return null;
        }

        $info = @getimagesizefromstring($content);
        if (! is_array($info) || ($info[2] ?? null) !== IMAGETYPE_WEBP) {
            return null;
        }

        set_error_handler(static fn (): bool => true);
        try {
            $gdImage = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($fullPath) : false;
            if ($gdImage === false && function_exists('imagecreatefromstring')) {
                $gdImage = @imagecreatefromstring($content);
            }
        } catch (\Throwable $e) {
            $gdImage = false;
        } finally {
            restore_error_handler();
        }

        if (! $gdImage) {
            return null;
        }

        try {
            imagealphablending($gdImage, true);
            imagesavealpha($gdImage, true);

            ob_start();
            $encoded = @imagepng($gdImage);
            $pngBytes = ob_get_clean();

            if (! $encoded || $pngBytes === false || $pngBytes === '') {
                return null;
            }

            return 'data:image/png;base64,'.base64_encode($pngBytes);
        } finally {
            imagedestroy($gdImage);
        }
    }
}
