@props(['value'])
@php
    $text = $value instanceof \BackedEnum ? $value->value : (string) $value;
    $tone = match ($text) {
        'active', 'accepted', 'approved', 'completed', 'live' => 'good',
        'pending', 'open', 'upcoming', 'soon', 'review' => 'warn',
        'suspended', 'rejected', 'cancelled', 'failed' => 'bad',
        default => '',
    };
@endphp
<span {{ $attributes->class(['pill', $tone]) }}>{{ $text === 'none' ? 'Not verified' : ucfirst($text) }}</span>
