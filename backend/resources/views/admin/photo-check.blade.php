{{-- The panel on the right of Photo review: only what an admin needs next to the photos. --}}
@use('App\Enums\PhotoProblem')
<header class="sticky top-0 z-10 flex flex-wrap items-center gap-2 border-b border-line bg-card px-3.5 py-2.5"><h2>Photo check</h2>
    <nav class="tabs mb-0! ml-auto" aria-label="Period">@foreach (\App\Services\InsightsService::PERIODS as $n)<a class="px-2!" data-panel-link href="{{ route('admin.photos.safety', ['days' => $n]) }}" title="Last {{ $n }} days" @if ($days === $n) aria-current="page" @endif>{{ $n }}d</a>@endforeach</nav></header>
<div class="divide-y divide-line">
    <section class="flex items-center gap-3 p-3.5">
        <span @class(['grid size-10 flex-none place-items-center rounded-xl', 'bg-good-bg text-good' => $service, 'bg-bad-bg text-bad' => ! $service])><x-dynamic-component :component="$service ? 'lucide-shield-check' : 'lucide-shield-alert'" class="size-5" /></span>
        <div class="min-w-0"><h2>{{ $service ? 'The service is healthy' : ($isSetUp ? 'The service does not answer' : 'The service is not set up') }}</h2>
            <p class="text-[13px] text-soft">{{ $service ? 'Answers in '.$answeredIn.' ms, running for '.now()->subSeconds($service['uptime_seconds'])->diffForHumans(syntax: true) : ($isSetUp ? 'New photos wait for an admin until it is back. Look at the photo-check process on the server.' : 'New photos wait for an admin. Set PHOTO_CHECK_URL and PHOTO_CHECK_KEY to turn it on.') }}</p></div>
    </section>

    @foreach (array_filter([
        'Photos' => $service ? [number_format($service['total']['scans']).' checked'.($service['average_ms'] === null ? '' : ', '.$service['average_ms'].' ms each'), ['Fine' => $service['total']['ok'], 'For admin' => $service['total']['review'], 'Refused' => $service['total']['refuse']]] : null,
        'Face scans' => $service ? [number_format(array_sum($service['faces'])).' done', ['Matched' => $service['faces']['ok'], 'For admin' => $service['faces']['review'], 'Refused' => $service['faces']['refuse']]] : null,
    ]) as $title => [$note, $numbers])
        <section class="p-3.5"><div class="flex items-baseline justify-between gap-2"><h2>{{ $title }}</h2><span class="text-xs text-soft">{{ $note }}</span></div>
            <dl class="mt-2 grid grid-cols-3 gap-2">@foreach ($numbers as $name => $n)<div class="rounded-lg bg-sunk px-2 py-1.5 text-center"><dd class="font-display text-xl/7 font-bold">{{ number_format($n) }}</dd><dt class="text-xs whitespace-nowrap text-soft">{{ $name }}</dt></div>@endforeach</dl></section>
    @endforeach

    @if ($reasons)
    <section class="p-3.5"><h2>What was wrong</h2>
        @foreach (array_slice($reasons, 0, 5) as $name => $n)
            <div class="mt-2"><div class="flex justify-between gap-2 text-[13px]"><span>{{ $name }}</span><b class="tabular-nums">{{ number_format($n) }}</b></div><div class="h-1.5 overflow-hidden rounded-full bg-sunk"><i class="block h-full rounded-full" style="width:{{ $n / max($reasons) * 100 }}%;background:var(--c1)"></i></div></div>
        @endforeach
    </section>
    @endif

    <section class="p-3.5"><h2>Members</h2><p class="text-xs text-soft">Only approved people are shown in the app</p>
        <ul class="mt-1.5 grid gap-1 text-[13px]">@foreach ($people as $name => $n)<li class="flex justify-between gap-2"><span>{{ $name }}</span><b class="tabular-nums">{{ number_format($n) }}</b></li>@endforeach</ul></section>

    @if ($service)
    <section class="p-3.5"><h2>Latest checks today</h2>
        <ul class="divide-y divide-line">
            @forelse ($lines as $line)
                @php
                    $user = $users[$line['ref'] ?? ''] ?? null;
                    $what = ['scan' => ($line['source'] ?? '') === 'google' ? 'Google picture' : 'Profile photo', 'faces' => 'Face scan', 'same' => 'New photo compared', 'failed' => 'Could not be checked', 'denied' => 'Wrong key', 'started' => 'Service started', 'stopped' => 'Service stopped'][$line['event']] ?? $line['event'];
                    [$tone, $result] = ['ok' => ['good', 'Fine'], 'review' => ['warn', 'For admin'], 'refuse' => ['bad', 'Refused']][$line['verdict'] ?? ''] ?? (in_array($line['event'], ['failed', 'denied']) ? ['bad', 'Problem'] : ['', 'Noted']);
                    $why = collect($line['reasons'] ?? [])->map(fn ($r) => PhotoProblem::tryFrom($r)?->label() ?? $r)->join(', ') ?: ($line['problem'] ?? '');
                @endphp
                <li class="py-2 text-[13px]">
                    <div class="flex items-center gap-2">@if ($user)<a class="min-w-0 truncate font-semibold text-ink" data-drawer href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a>@else<span class="min-w-0 truncate">{{ $what }}</span>@endif<span class="pill ml-auto flex-none {{ $tone }}">{{ $result }}</span></div>
                    <div class="flex gap-2 text-xs text-soft"><span class="min-w-0 wrap-anywhere">{{ collect([$user ? $what : '', $why])->filter()->join(': ') }}</span><span class="ml-auto flex-none tabular-nums">{{ substr($line['at'], 11, 8) }}</span></div>
                </li>
            @empty <li class="pt-1 text-[13px] text-soft">Nothing yet. Checked photos appear here.</li> @endforelse
        </ul>
    </section>
    @endif
</div>
