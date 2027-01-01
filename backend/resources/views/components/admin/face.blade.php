@props(['user', 'big' => false])
@php
    $url = $user->chosenPhoto()?->url();
    $letter = mb_strtoupper(mb_substr($user->name, 0, 1));
@endphp
@if ($url)
    <img @class(['face', 'big' => $big]) src="{{ $url }}" alt="" loading="lazy" data-letter="{{ $letter }}" onerror="const s = document.createElement('span'); s.className = this.className; s.textContent = this.dataset.letter; this.replaceWith(s)">
@else
    <span @class(['face', 'big' => $big]) aria-hidden="true">{{ $letter }}</span>
@endif
