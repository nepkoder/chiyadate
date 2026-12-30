{{-- One field for "from" and "to", with quick choices. Works with the controllers' FiltersByDate trait. --}}
@props(['label' => 'Date', 'range', 'future' => false])
@php
    $today = now(config('chiya.timezone'))->startOfDay();
    $quick = $future
        ? ['Today' => [$today, $today], 'Next 7 days' => [$today, $today->copy()->addDays(6)], 'This month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()], 'Last 30 days' => [$today->copy()->subDays(29), $today]]
        : ['Today' => [$today, $today], 'Last 7 days' => [$today->copy()->subDays(6), $today], 'This month' => [$today->copy()->startOfMonth(), $today], 'Last 30 days' => [$today->copy()->subDays(29), $today]];
@endphp
<div class="flex flex-wrap items-center gap-1.5" data-range>
    <div class="relative">
        <x-lucide-calendar-days class="i pointer-events-none absolute top-1/2 left-2.5 -translate-y-1/2 text-tea" />
        <input type="text" readonly data-range-input placeholder="{{ $label }}: any day" aria-label="{{ $label }} range" value="{{ $range['from'] && $range['to'] ? $range['from'].' to '.$range['to'] : '' }}" class="w-62! cursor-pointer pl-8.5!">
    </div>
    <input type="hidden" name="from" value="{{ $range['from'] }}"><input type="hidden" name="to" value="{{ $range['to'] }}">
    @foreach ($quick as $name => [$from, $to])
        <button type="button" class="btn btn-sm aria-pressed:border-brand aria-pressed:bg-brand aria-pressed:text-on-brand" data-quick="{{ $from->toDateString() }},{{ $to->toDateString() }}" aria-pressed="{{ $range['from'] === $from->toDateString() && $range['to'] === $to->toDateString() ? 'true' : 'false' }}">{{ $name }}</button>
    @endforeach
    @if ($range['from'])<button type="button" class="btn btn-sm btn-bad" data-quick=","><x-lucide-x class="i" /> Clear dates</button>@endif
</div>
