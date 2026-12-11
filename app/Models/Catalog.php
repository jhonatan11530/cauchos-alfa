<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class Catalog extends Model
{
    public const VALID_TEMPLATES = ['default', 'catalogo-web'];

    protected $fillable = [
        'name',
        'description',
        'company_name',
        'logo_path',
        'contact_email',
        'contact_phone',
        'contact_address',
        'notes',
        'is_active',
        'use_for_public_order',
        'template',
        'category_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'use_for_public_order' => 'boolean',
            'category_order' => 'array',
        ];
    }

    /**
     * Retorna el catálogo activo designado para ordenar el catálogo web público.
     */
    public static function publicOrderCatalog(): ?self
    {
        return static::where('is_active', true)
            ->where('use_for_public_order', true)
            ->first();
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)
            ->withPivot('sort_order')
            ->orderByPivot('sort_order')
            ->orderBy('products.id');
    }

    public static function categoryKeyForProduct(Product $product): string
    {
        return $product->category_id !== null ? (string) $product->category_id : 'uncategorized';
    }

    public function resolveTemplateView(): string
    {
        $template = in_array($this->template, self::VALID_TEMPLATES, true)
            ? $this->template
            : 'default';

        $viewName = 'admin.catalogs.templates.'.$template;

        return view()->exists($viewName)
            ? $viewName
            : 'admin.catalogs.templates.default';
    }

    public function orderedProductsForPdf(): Collection
    {
        $this->loadMissing(['products.category', 'products.images']);

        $products = $this->products
            ->filter(fn (Product $product) => (bool) $product->is_active)
            ->sortBy(fn (Product $product) => sprintf('%010d_%010d', (int) ($product->pivot->sort_order ?? 0), $product->id))
            ->values();

        if ($products->isEmpty()) {
            return collect();
        }

        $groupedByKey = $products->groupBy(fn (Product $product) => self::categoryKeyForProduct($product));

        $configuredOrder = collect(is_array($this->category_order) ? $this->category_order : [])
            ->filter(fn ($key) => is_scalar($key))
            ->map(fn ($key) => trim((string) $key))
            ->filter(fn (string $key) => $key !== '')
            ->unique()
            ->values();

        $groupedKeys = $groupedByKey->keys()->map(fn ($key) => (string) $key);

        $orderedKeys = $configuredOrder
            ->filter(fn (string $key) => $groupedByKey->has($key))
            ->merge($groupedKeys->diff($configuredOrder))
            ->values();

        $ordered = collect();
        foreach ($orderedKeys as $key) {
            foreach ($groupedByKey->get($key, collect()) as $product) {
                $ordered->push($product);
            }
        }

        return $ordered;
    }

    public function groupedOrderedProductsForPdf(): Collection
    {
        return $this->orderedProductsForPdf()->groupBy(function (Product $product) {
            return $product->category?->name ?? 'Otros Productos';
        });
    }

    /**
     * Genera un Data URI base64 del logo para renderizado directo en PDFs (Dompdf).
     */
    public function logoDataUri(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return app(\App\Services\WebpImageService::class)->toDompdfDataUri($this->logo_path);
    }
}
