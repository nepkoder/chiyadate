<?php

namespace App\Models;

use App\Enums\FeatureStatus;
use App\Services\CatalogueService;
use Illuminate\Database\Eloquent\Model;

class Feature extends Model
{
    protected $fillable = ['key', 'name', 'description', 'status', 'is_built', 'sort_order'];

    protected function casts(): array
    {
        return ['status' => FeatureStatus::class, 'is_built' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => CatalogueService::forget());
    }
}
