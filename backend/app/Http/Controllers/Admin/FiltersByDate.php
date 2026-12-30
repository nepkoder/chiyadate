<?php

namespace App\Http\Controllers\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Reads ?from=2026-01-01&to=2026-01-31 as whole days in Nepal time. */
trait FiltersByDate
{
    /** @return array{from: ?string, to: ?string} */
    private function dateRange(Request $request): array
    {
        $days = array_map(
            fn ($value) => is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null,
            [$request->query('from'), $request->query('to')],
        );
        if (in_array(null, $days, true)) {
            return ['from' => null, 'to' => null];
        }
        sort($days);

        return ['from' => $days[0], 'to' => $days[1]];
    }

    /** @param array{from: ?string, to: ?string} $range */
    private function whereInRange(Builder $query, string $column, array $range): void
    {
        if ($range['from'] === null) {
            return;
        }
        $zone = config('chiya.timezone');
        $query->where($column, '>=', CarbonImmutable::parse($range['from'], $zone)->startOfDay()->utc())
            ->where($column, '<', CarbonImmutable::parse($range['to'], $zone)->addDay()->startOfDay()->utc());
    }
}
