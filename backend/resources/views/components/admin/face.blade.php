@props(['user', 'big' => false])
@php $url = $user->relationLoaded('approvedPhoto') ? ($user->approvedPhoto?->url() ?? $user->googlePhotoUrl()) : null; @endphp
@if ($url)
    <img @class(['face', 'big' => $big]) src="{{ $url }}" alt="" loading="lazy" referrerpolicy="no-referrer">
@else
    <span @class(['face', 'big' => $big]) aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
@endif
