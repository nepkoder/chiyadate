<?php

namespace App\Services;

use App\Enums\FeatureStatus;
use App\Models\Feature;
use App\Models\GuffTopic;
use App\Models\Interest;
use App\Models\Tea;
use Illuminate\Support\Facades\Cache;

/** Everything the app needs to draw its forms, in one cached response. */
class CatalogueService
{
    private const KEY = 'catalogue.v3';

    public function all(): array
    {
        $lists = Cache::rememberForever(self::KEY, fn () => [
            'interests' => $this->items(Interest::class),
            'teas' => $this->items(Tea::class),
            'topics' => $this->items(GuffTopic::class),
            'features' => Feature::query()
                ->whereNot('status', FeatureStatus::Hidden)
                ->orderBy('sort_order')
                ->get()
                ->map(fn (Feature $f) => [
                    'key' => $f->key,
                    // A section that is not built yet can only be teased.
                    'status' => $f->is_built ? $f->status->value : FeatureStatus::Soon->value,
                ])->all(),
        ]);
        // The address depends on the request, so only the path is cached.
        foreach ($lists['teas'] as &$tea) {
            $tea['photo_url'] = isset($tea['photo_path']) ? url('storage/'.$tea['photo_path']) : null;
            unset($tea['photo_path']);
        }

        foreach ($lists['features'] as &$feature) {
            $feature['photo_url'] = asset('images/features/'.str_replace(['chiya_', 'guff_', '_chiya'], '', $feature['key']).'.jpg');
        }

        return $lists;
    }

    public static function forget(): void
    {
        Cache::forget(self::KEY);
    }

    private function items(string $model): array
    {
        return $model::query()->active()->get()->map(fn ($item) => array_filter(
            $item->only(['id', 'name', 'name_ne', ...(in_array($model, [Tea::class, GuffTopic::class], true) ? ['description', 'description_ne'] : []), ...($model === Tea::class ? ['photo_path'] : [])]),
            fn ($value) => $value !== null,
        ))->all();
    }
}
