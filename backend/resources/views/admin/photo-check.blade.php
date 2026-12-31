@use('App\Enums\PhotoProblem')
<x-admin.layout title="Photo check">
    <x-slot:actions><x-admin.period :days="$days" route="admin.photos.safety" /></x-slot:actions>
    <div class="grid content-start gap-3">
        <section @class(['card flex flex-wrap items-center gap-x-6 gap-y-2 p-3.5'])>
            <span @class(['grid size-10 flex-none place-items-center rounded-xl', 'bg-good-bg text-good' => $service, 'bg-bad-bg text-bad' => ! $service])><x-dynamic-component :component="$service ? 'lucide-shield-check' : 'lucide-shield-alert'" class="size-5" /></span>
            <div class="min-w-0 flex-1 basis-64"><h2>{{ $service ? 'The service is healthy' : ($isSetUp ? 'The service does not answer' : 'The service is not set up') }}</h2>
                <p class="text-[13px] text-soft">{{ $service ? 'Every new photo and face is checked at once.' : ($isSetUp ? 'New photos wait for an admin until it is back. Look at the photo-check process on the server.' : 'New photos wait for an admin. Set PHOTO_CHECK_URL and PHOTO_CHECK_KEY to turn it on.') }}</p></div>
            @if ($service)
                <dl class="flex flex-wrap gap-x-6 gap-y-1">@foreach (['Answers in' => $answeredIn.' ms', 'Running for' => now()->subSeconds($service['uptime_seconds'])->diffForHumans(syntax: true), 'Version' => $service['version']] as $name => $value)<div><dt class="text-xs text-soft">{{ $name }}</dt><dd class="font-semibold">{{ $value }}</dd></div>@endforeach</dl>
            @endif
        </section>

        @if ($service)
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
            @foreach ([['Photos checked', number_format($service['total']['scans']), 'scan-search'], ['Fine', number_format($service['total']['ok']), 'check'], ['For an admin', number_format($service['total']['review']), 'eye'], ['Refused', number_format($service['total']['refuse']), 'ban'], ['Time per photo', $service['average_ms'] === null ? '–' : $service['average_ms'].' ms', 'clock']] as [$name, $value, $icon])
                <div class="card px-3.5 py-2"><div class="flex items-center gap-1.5 text-[13px] text-soft"><x-dynamic-component :component="'lucide-'.$icon" class="i text-tea" /> {{ $name }}</div><div class="font-display text-[28px]/9 font-bold">{{ $value }}</div></div>
            @endforeach
        </div>
        <section class="card flex min-w-0 flex-col p-3.5"><header class="mb-2 flex flex-wrap items-center gap-x-4"><h2>Photos checked each day</h2><ul class="ml-auto flex gap-4 text-[13px] text-soft">@foreach (['Fine', 'For an admin', 'Refused'] as $i => $name)<li class="flex items-center gap-1.5"><i class="h-0.75 w-4 rounded" style="background:var(--c{{ $i + 1 }})"></i>{{ $name }}</li>@endforeach</ul></header>
            <x-admin.chart type="line" class="h-56" :labels="array_map(fn ($d) => \Carbon\Carbon::parse($d['day'])->format('j M'), $service['days'])" :series="['fine' => array_column($service['days'], 'ok'), 'for an admin' => array_column($service['days'], 'review'), 'refused' => array_column($service['days'], 'refuse')]" name="Photos checked" /></section>
        @endif

        <div class="grid gap-3 lg:grid-cols-3">
            <x-admin.donut title="Members" note="Only approved people are shown in the app" :rows="$people" under="members" />
            @if ($service)
            <x-admin.donut title="Face scans" note="Is it the person on the photo?" :rows="['Matched' => $service['faces']['ok'], 'Review' => $service['faces']['review'], 'Refused' => $service['faces']['refuse']]" under="scans" />
            <section class="card p-3.5"><h2>What was wrong</h2><p class="text-xs text-soft">Photos and face scans that did not pass at once</p>
                @forelse ($reasons as $name => $n)
                    <div class="mt-2"><div class="flex justify-between text-[13px]"><span>{{ $name }}</span><b class="tabular-nums">{{ $n }}</b></div><div class="h-1.5 overflow-hidden rounded-full bg-sunk"><i class="block h-full rounded-full" style="width:{{ $n / max($reasons) * 100 }}%;background:var(--c1)"></i></div></div>
                @empty <p class="py-8 text-center text-soft">Nothing in this period.</p> @endforelse
            </section>
            @endif
        </div>

        @if ($service)
        <section class="card"><header class="card-head"><h2>Latest from the log file of the service</h2></header>
            @if (! $lines) <x-admin.empty title="Nothing today" icon="scroll-text">Checked photos appear here.</x-admin.empty> @else
            <div class="overflow-x-auto"><table class="whitespace-nowrap"><thead><tr><th>Time</th><th>What</th><th>Who</th><th>Result</th><th>Why</th><th class="text-right!">Took</th></tr></thead><tbody>
                @foreach ($lines as $line)
                    @php
                        $user = $users[$line['ref'] ?? ''] ?? null;
                        $what = ['scan' => ($line['source'] ?? '') === 'google' ? 'Google picture' : 'Profile photo', 'faces' => 'Face scan', 'same' => 'New photo compared', 'failed' => 'Could not be checked', 'denied' => 'Wrong key', 'started' => 'Service started', 'stopped' => 'Service stopped'][$line['event']] ?? $line['event'];
                        [$tone, $result] = ['ok' => ['good', 'Fine'], 'review' => ['warn', 'For an admin'], 'refuse' => ['bad', 'Refused']][$line['verdict'] ?? ''] ?? (in_array($line['event'], ['failed', 'denied']) ? ['bad', 'Problem'] : ['', 'Noted']);
                    @endphp
                    <tr><td class="tabular-nums">{{ substr($line['at'], 11, 8) }}</td><td>{{ $what }}</td>
                        <td>@if ($user)<a class="font-semibold text-ink" data-drawer href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a>@else<span class="text-soft">–</span>@endif</td>
                        <td><span class="pill {{ $tone }}">{{ $result }}</span></td>
                        <td>{{ collect($line['reasons'] ?? [])->map(fn ($r) => PhotoProblem::tryFrom($r)?->label() ?? $r)->join(', ') ?: ($line['problem'] ?? '–') }}</td>
                        <td class="text-right tabular-nums">{{ isset($line['ms']) ? $line['ms'].' ms' : '–' }}</td></tr>
                @endforeach
            </tbody></table></div>@endif
        </section>
        @endif
    </div>
</x-admin.layout>
