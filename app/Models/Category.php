<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(static fn () => \App\Http\Controllers\SitemapController::clearCache());
        static::deleted(static fn () => \App\Http\Controllers\SitemapController::clearCache());
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
