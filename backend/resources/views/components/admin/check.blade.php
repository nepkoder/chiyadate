{{-- What the photo check said, in a few words. --}}
@props(['check'])
@php
    [$tone, $text] = match ($check->verdict) {
        'ok' => ['good', 'Passed'],
        'unchecked' => ['', 'Not checked'],
        default => ['warn', collect($check->problems)->map->label()->join(', ') ?: 'Not sure'],
    };
@endphp
<span {{ $attributes->class(['pill', $tone]) }}>{{ $text }}</span>
