@use('App\Services\JourneyService')
<x-admin.layout title="App flow">
    <x-slot:actions><x-admin.period :days="$days" route="admin.journeys" /></x-slot:actions>
    <div class="grid content-start gap-3">
        @if (! $summary->sessions)
            <section class="card"><x-admin.empty title="No app visits recorded yet" icon="route">As soon as people use the app, every screen and step they take shows up here.</x-admin.empty></section>
        @else
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-3">
            @foreach ([['App visits', number_format($summary->sessions), 'smartphone'], ['Members', number_format($summary->people), 'users'], ['Guests', number_format($summary->guests), 'footprints'], ['Screens per visit', number_format($summary->screens, 1), 'layers'], ['Time per visit', JourneyService::time($summary->seconds), 'clock'], ['Visits with invite sent', number_format(end($funnels['Making an invitation']) / $summary->sessions * 100, 1).'%', 'send']] as [$name, $value, $icon])
                <div class="card px-3.5 py-2"><div class="flex items-center gap-1.5 text-[13px] text-soft"><x-dynamic-component :component="'lucide-'.$icon" class="i text-tea" /> {{ $name }}</div><div class="font-display text-[28px]/9 font-bold">{{ $value }}</div></div>
            @endforeach
        </div>
        <section class="card overflow-x-auto px-3.5 pt-2.5 pb-3">
            <h2>The first five screens of a visit</h2><p class="text-xs text-soft">Share of all visits. "Left" means the visit ended before this point.</p>
            <div class="mt-2 grid min-w-200 grid-cols-5 gap-3">
                @foreach ($path as $n => $rows)
                    @php $shown = array_slice($rows, 0, 5, true); $other = array_sum($rows) - array_sum($shown); $left = $summary->sessions - array_sum($rows); @endphp
                    <div><div class="mb-1 text-xs font-semibold text-soft">Screen {{ $n }}</div>
                        <ul class="grid gap-1">@foreach ($shown + array_filter(['Other screens' => $other, 'Left' => $left], fn ($v) => $v > 0) as $name => $total)
                            @php $share = $total / $summary->sessions * 100; $gone = $name === 'Left'; @endphp
                            <li class="relative flex h-7 items-center justify-between gap-2 overflow-hidden rounded-md bg-sunk px-2 text-[13px]"><i class="absolute inset-y-0 left-0" style="width:{{ $share }}%;background:color-mix(in oklab, var({{ $gone ? '--soft' : '--c1' }}) 28%, var(--sunk))"></i><span class="relative truncate {{ $gone ? 'text-soft' : 'font-semibold' }}">{{ $name }}</span><span class="relative tabular-nums">{{ round($share) }}%</span></li>
                        @endforeach</ul></div>
                @endforeach
            </div>
        </section>
        <div class="grid gap-3 lg:grid-cols-3">
            @foreach ($funnels as $title => $rows)
                <section class="card flex min-w-0 flex-col p-3.5"><h2>{{ $title }}</h2><p class="mb-2 text-xs text-soft">Visits that reached each step{{ reset($rows) ? ', '.round(end($rows) / reset($rows) * 100).'% finished' : '' }}</p>
                    @if (array_sum($rows))<x-admin.chart type="bar" class="h-56" :labels="array_keys($rows)" :series="['visits' => array_values($rows)]" :name="$title" />@else<p class="m-auto py-8 text-soft">Nobody has started this in this period.</p>@endif</section>
            @endforeach
            <x-admin.donut title="What people do" note="Actions besides opening screens" :rows="array_slice($actions, 0, 5)" under="actions" />
        </div>
        <div class="grid gap-3 xl:grid-cols-2">
            <div class="flex flex-col gap-3"><section class="card overflow-x-auto"><header class="card-head"><h2>Screens</h2></header>
                <table class="whitespace-nowrap"><thead><tr><th>Screen</th><th class="text-right!">Opened</th><th class="text-right!">People</th><th class="text-right!">Time on it</th><th class="text-right!">Left the app here</th></tr></thead><tbody>
                    @foreach ($screens as $s)<tr><td class="font-semibold">{{ $s['name'] }}</td><td class="text-right tabular-nums">{{ $s['views'] }}</td><td class="text-right tabular-nums">{{ $s['people'] }}</td><td class="text-right tabular-nums">{{ JourneyService::time($s['seconds']) }}</td><td class="text-right tabular-nums">{{ round($s['exits'] / $s['views'] * 100) }}%</td></tr>@endforeach
                </tbody></table></section>
            <section class="card flex-1 p-3.5"><h2>Do people come back?</h2><p class="text-xs text-soft">Share of the people who joined in a week and used the app again later</p>
                <div class="overflow-x-auto"><table class="mt-1 text-center"><thead><tr><th>Joined in the week of</th><th class="text-right!">People</th>@for ($w = 1; $w <= 7; $w++)<th class="text-center!">{{ $w }} {{ Str::plural('week', $w) }}</th>@endfor</tr></thead><tbody>
                    @foreach ($cohorts as $row)<tr><td class="text-left whitespace-nowrap">{{ $row['week']->format('j M') }}</td><td class="text-right tabular-nums">{{ $row['joined'] }}</td>
                        @for ($w = 1; $w <= 7; $w++)@php $share = round(($row['back'][$w] ?? 0) / $row['joined'] * 100); $known = $row['week']->addWeeks($w)->isPast(); @endphp<td class="p-0.5!">@if ($known)<span class="block rounded-md py-1 tabular-nums {{ $share > 55 ? 'text-on-brand' : '' }}" style="background:color-mix(in oklab, var(--c1) {{ $share }}%, var(--sunk))">{{ $share }}%</span>@endif</td>@endfor</tr>@endforeach
                </tbody></table></div></section></div>
            <div class="grid content-start gap-3">
            <section class="card overflow-x-auto"><header class="card-head"><h2>Where they go next</h2></header>
                <table><thead><tr><th>From</th><th>Then most often</th></tr></thead><tbody>
                    @foreach ($moves as $move)<tr><td class="font-semibold whitespace-nowrap">{{ $move['name'] }}</td><td><div class="flex flex-wrap gap-1.5 py-0.5">@foreach ($move['next'] as $name => $total)<span class="inline-flex items-center gap-1.5 rounded-md bg-sunk px-2 whitespace-nowrap"><x-lucide-arrow-right class="size-3.5 text-tea" /> {{ $name }} <b class="tabular-nums">{{ round($total / $move['total'] * 100) }}%</b></span>@endforeach</div></td></tr>@endforeach
                </tbody></table></section>
            <section class="card min-w-0 p-3.5">
                <h2>When people use the app</h2><p class="text-xs text-soft">Visits by weekday and hour, Nepal time</p>
                @php $busiest = max(1, max(array_map(max(...), $hours))); @endphp
                <div class="mt-2 grid grid-cols-[30px_repeat(24,minmax(0,1fr))] gap-0.5 text-[11px] text-soft">
                    @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $d => $name)
                        <span class="self-center">{{ $name }}</span>
                        @foreach ($hours[$d] as $h => $n)<i class="heat {{ $h > 11 ? 'tip-left' : '' }}" style="background:color-mix(in oklab, var(--c1) {{ $n ? round(12 + $n / $busiest * 88) : 0 }}%, var(--sunk))" data-tip="{{ $name }} {{ date('g a', $h * 3600) }}, {{ $n }} {{ Str::plural('visit', $n) }}"></i>@endforeach
                    @endforeach
                    <span></span>@for ($h = 0; $h < 24; $h += 3)<span class="col-span-3">{{ date('g a', $h * 3600) }}</span>@endfor
                </div>
            </section>
            </div>
        </div>
        <section class="card overflow-x-auto"><header class="card-head"><h2>Latest visits</h2><span class="text-xs text-soft">click a person to see all their visits, or a guest to see that day</span></header>
            <table><thead><tr><th>Person</th><th>Started</th><th class="text-right!">Length</th><th>Path</th></tr></thead><tbody>
                @foreach ($sessions as $s)<tr><td class="whitespace-nowrap">@if ($s['user'])<x-admin.person :user="$s['user']" />@else<a class="font-semibold text-ink" href="{{ route('admin.activity.index', ['date' => $s['started']->timezone(config('chiya.timezone'))->toDateString(), 'search' => $s['guest']]) }}">{{ \App\Services\AppTracker::guestName($s['guest']) }}</a>@endif</td><td><x-admin.time :at="$s['started']" format="j M, g:i a" /></td><td class="text-right whitespace-nowrap tabular-nums">{{ JourneyService::time($s['seconds']) }}</td>
                    <td><div class="flex flex-wrap items-center gap-x-1 gap-y-0.5">@foreach ($s['events']->where('name', 'screen')->take(14) as $e)@if (! $loop->first)<x-lucide-chevron-right class="size-3 text-soft" />@endif<span class="whitespace-nowrap">{{ $e['label'] }}</span>@endforeach</div></td></tr>@endforeach
            </tbody></table></section>
        @endif
    </div>
</x-admin.layout>
