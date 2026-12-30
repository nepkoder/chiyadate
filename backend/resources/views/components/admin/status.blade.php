@props(['value'])
@php
    $text = $value instanceof \BackedEnum ? $value->value : (string) $value;
    $tone = match ($text) {
        'active', 'accepted', 'approved', 'completed', 'live' => 'good',
        'pending', 'open', 'upcoming', 'soon' => 'warn',
        'suspended', 'rejected', 'cancelled', 'failed' => 'bad',
        default => '',
    };
@endphp
<span {{ $attributes->class(['pill', $tone]) }}>{{ ucfirst($text) }}</span>
