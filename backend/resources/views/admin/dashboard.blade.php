<x-admin.layout title="Dashboard">
    <x-slot:actions><x-admin.period :days="$days" route="admin.dashboard" /></x-slot:actions>
    <div class="grid gap-3 xl:grid-rows-[auto_minmax(300px,1.15fr)_minmax(290px,1fr)]">
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($tiles as $tile)
                <section class="card relative min-w-0 overflow-hidden p-3.5">
                    <div class="flex items-center gap-2.5"><span class="grid size-9 place-items-center rounded-xl bg-warn-bg text-tea"><x-dynamic-component :component="'lucide-'.$tile['icon']" class="size-4.5" /></span><h2 class="font-sans text-[15px] font-semibold">{{ $tile['name'] }}</h2>
                        @if ($tile['change'])<span title="Compared with {{ $tile['against'] }}" class="ml-auto inline-flex items-center gap-1 rounded-full px-2 text-xs/5 font-semibold {{ $tile['change'] > 0 ? 'bg-good-bg text-good' : 'bg-bad-bg text-bad' }}"><x-dynamic-component :component="'lucide-'.($tile['change'] > 0 ? 'trending-up' : 'trending-down')" class="size-3.5" />{{ abs($tile['change']) }}%</span>@endif</div>
                    <div class="mt-1 flex items-end justify-between gap-3"><div class="min-w-0"><div class="font-display text-[34px]/10 font-bold">{{ $tile['value'] }}</div><div class="truncate text-[13px] text-soft">{{ $tile['note'] }}</div></div>
                        <x-admin.chart type="spark" class="h-12 w-2/5 flex-none" :labels="array_keys($tile['trend'])" :series="['' => $tile['trend']]" /></div>
                </section>
            @endforeach
        </div>

        <div class="grid min-h-0 gap-3 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <section class="card flex min-w-0 flex-col p-3.5 max-xl:h-80">
                <header class="mb-2 flex flex-wrap items-center gap-x-4"><h2>Active people</h2><ul class="ml-auto flex gap-4 text-[13px] text-soft"><li class="flex items-center gap-1.5"><i class="h-0.75 w-4 rounded" style="background:var(--c1)"></i>Each day</li><li class="flex items-center gap-1.5"><i class="h-0.75 w-4 rounded" style="background:var(--c2)"></i>Over 7 days</li></ul></header>
                <x-admin.chart type="line" class="flex-1" :labels="$labels" :series="['on the day' => $active['daily'], 'over 7 days' => $active['weekly']]" name="Active people" />
            </section>
            <x-admin.donut title="How invitations end" :rows="$answers" under="invitations" />
        </div>

        <div class="grid min-h-0 gap-3 lg:grid-cols-2 xl:grid-cols-3">
            <x-admin.donut title="Why people are here" :rows="$purposes" under="choices" />
            <section class="card flex min-w-0 flex-col p-3.5"><h2>What stands out</h2>
                <ul class="mt-1.5 grid flex-1 content-start gap-0.5">
                    @forelse (array_slice($highlights, 0, 5) as $item)
                        @php $alert = $item['icon'] === 'shield-alert'; @endphp
                        <li><a @if ($item['link']) href="{{ $item['link'] }}" @endif class="-mx-1.5 flex items-center gap-3 rounded-lg px-1.5 py-1.5 text-ink hover:no-underline {{ $item['link'] ? 'hover:bg-sunk' : '' }}"><span class="grid size-8 flex-none place-items-center rounded-lg {{ $alert ? 'bg-bad-bg text-bad' : 'bg-warn-bg text-tea' }}"><x-dynamic-component :component="'lucide-'.$item['icon']" class="i" /></span>
                            <span class="min-w-0 leading-snug"><b class="block truncate">{{ $item['title'] }}</b><span class="block truncate text-[13px] text-soft">{{ $item['detail'] }}</span></span>@if ($item['link'])<x-lucide-chevron-right class="i ml-auto text-soft" />@endif</a></li>
                    @empty <li class="py-4 text-soft">Findings appear here once people use the app.</li> @endforelse
                </ul></section>
            <section class="card flex min-w-0 flex-col p-3.5 lg:max-xl:col-span-2"><h2>For you to do</h2>
                <div class="mt-2 grid grid-cols-3 gap-2">
                    @foreach ($attention as [$name, $count, $link, $icon])<a href="{{ $link }}" class="rounded-xl px-3 py-2 leading-tight hover:no-underline hover:brightness-97 {{ $count ? 'bg-bad-bg text-bad' : 'bg-good-bg text-good' }}"><span class="flex items-center justify-between"><b class="font-display text-2xl/7">{{ $count }}</b><x-dynamic-component :component="'lucide-'.($count ? $icon : 'check')" class="i" /></span><span class="text-[13px]">{{ $name }}</span></a>@endforeach
                </div>
                <div class="mt-3 flex items-baseline"><h2 class="text-sm">Next meetups</h2><a class="ml-auto text-[13px]" href="{{ route('admin.meetups', ['status' => 'upcoming']) }}">See all</a></div>
                @forelse ($nextMeetups as $meetup)
                    <div class="flex items-center gap-2.5 border-b border-line py-1.5 last:border-0"><span class="flex flex-none -space-x-2.5">@foreach ($meetup->participants->take(2) as $person)<span class="rounded-full ring-2 ring-card"><x-admin.face :user="$person" /></span>@endforeach</span><b class="truncate">{{ $meetup->participants->take(2)->map(fn ($p) => strtok($p->name, ' '))->join(' and ') }}</b><span class="ml-auto text-[13px] text-soft"><x-admin.time :at="$meetup->starts_at" format="D j M, g:i a" /></span></div>
                @empty <p class="py-3 text-soft">Nothing planned yet.</p> @endforelse
            </section>
        </div>
    </div>
</x-admin.layout>
