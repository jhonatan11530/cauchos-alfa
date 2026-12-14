<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'reference',
        'image_path',
        'flyer_path',
        'description',
        'features',
        'availability',
        'is_active',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(static fn () => \App\Http\Controllers\SitemapController::clearCache());
        static::deleted(static fn () => \App\Http\Controllers\SitemapController::clearCache());
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function catalogs(): BelongsToMany
    {
        return $this->belongsToMany(Catalog::class)->withPivot('sort_order');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    /**
     * Resuelve la URL pública correcta del almacenamiento público con cache-busting opcional.
     */
    public static function getStorageUrl(?string $path, int|string|null $version = null): string
    {
        if (empty($path)) {
            return '';
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
            return $path;
        }

        // Strip leading slashes and any duplicate storage prefixes
        $cleanPath = preg_replace('#^(public/|storage/)+#', '', ltrim($path, '/'));
        $url = Storage::disk('public')->url($cleanPath);

        if ($version === null && Storage::disk('public')->exists($cleanPath)) {
            $version = Storage::disk('public')->lastModified($cleanPath);
        }

        if ($version !== null && $version !== '') {
            $separator = str_contains($url, '?') ? '&' : '?';
            $url .= $separator.'v='.rawurlencode((string) $version);
        }

        return $url;
    }

    /**
     * URLs de todas las imágenes del producto (galería nueva + imagen antigua) con versión.
     */
    public function imageUrls(): array
    {
        $urls = [];
        $productVersion = $this->updated_at?->timestamp;

        if ($this->flyer_path) {
            $urls[] = self::getStorageUrl($this->flyer_path, $productVersion);
        } elseif ($this->image_path) {
            $urls[] = self::getStorageUrl($this->image_path, $productVersion);
        }

        $galleryUrls = $this->images
            ->map(fn (ProductImage $img) => self::getStorageUrl($img->path, $img->updated_at?->timestamp ?? $productVersion))
            ->all();

        return array_merge($urls, $galleryUrls);
    }

    /**
     * Extensiones de imagen permitidas en el catálogo PDF (incluyendo WebP decodificable al vuelo).
     */
    private const ALLOWED_ORIGINAL_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    /**
     * Determina si la ruta corresponde a una imagen soportada.
     */
    private function isOriginalImageSupported(?string $path): bool
    {
        if (! $path) {
            return false;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($extension, self::ALLOWED_ORIGINAL_IMAGE_EXTENSIONS, true);
    }

    /**
     * Obtiene la ruta relativa de la imagen principal del producto (o primera compatible en galería).
     */
    public function primaryImagePath(): ?string
    {
        // 1. Usar la imagen principal si está en formato soportado
        if ($this->isOriginalImageSupported($this->image_path)) {
            return $this->image_path;
        }

        // 2. Si la principal es nula o no soportada, buscar la primera compatible en la galería
        foreach ($this->images as $image) {
            if ($this->isOriginalImageSupported($image->path)) {
                return $image->path;
            }
        }

        return null;
    }

    /**
     * Obtiene el Data URI de la imagen del producto compatible con DomPDF (convierte WebP al vuelo).
     */
    public function primaryImageDataUri(): ?string
    {
        $path = $this->primaryImagePath();
        if (! $path) {
            return null;
        }

        return app(\App\Services\WebpImageService::class)->toDompdfDataUri($path);
    }
}
