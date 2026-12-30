<?php

namespace App\Models;

use App\Services\CatalogueService;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Shared behaviour of the small, administrator-managed lists. */
abstract class CatalogueItem extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['is_active' => true, 'sort_order' => 0];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => CatalogueService::forget());
        static::deleted(fn () => CatalogueService::forget());
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function label(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ne' && $this->name_ne ? $this->name_ne : $this->name;
    }
}
