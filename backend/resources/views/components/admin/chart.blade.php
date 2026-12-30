{{-- type: line, bar, donut or spark. Drawn by resources/js/charts.js. --}}
@props(['type', 'labels', 'series', 'name' => null])
<div {{ $attributes->class('relative min-h-0 min-w-0') }}>
    <canvas data-chart="{{ $type }}" data-values="{{ json_encode(['labels' => $labels, 'series' => $series]) }}" @if ($name) role="img" aria-label="{{ $name }}: {{ $type === 'line' ? collect($series)->map(fn ($v, $k) => $k.' is '.end($v).' now, '.max($v).' at most')->join('; ') : collect($labels)->map(fn ($l, $i) => $l.' '.reset($series)[$i])->join(', ') }}" @else aria-hidden="true" @endif></canvas>
</div>
