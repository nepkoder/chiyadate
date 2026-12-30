@props(['title', 'rows', 'center' => null, 'under' => null, 'note' => null])
@php $total = array_sum($rows); @endphp
<section {{ $attributes->class('card flex min-w-0 flex-col p-3.5') }}>
    <h2>{{ $title }}</h2>@if ($note)<p class="text-xs text-soft">{{ $note }}</p>@endif
    @if (! $total) <p class="m-auto py-6 text-soft">Nothing to show for this period yet.</p> @else
    <div class="grid min-h-0 flex-1 grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] items-center gap-4 pt-2">
        <div class="relative mx-auto aspect-square w-full max-w-58">
            <x-admin.chart type="donut" class="size-full" :labels="array_keys($rows)" :series="[$title => array_values($rows)]" :name="$title" />
            <div class="pointer-events-none absolute inset-0 grid place-content-center text-center"><b class="font-display text-3xl/8">{{ $center ?? number_format($total) }}</b><span class="text-xs text-soft">{{ $under ?? 'in total' }}</span></div>
        </div>
        <ul class="grid gap-2">@foreach (array_keys($rows) as $i => $name)
            <li class="grid grid-cols-[auto_1fr_auto] items-center gap-2 leading-tight"><i class="size-2.5 rounded-full" style="background:var(--c{{ $i + 1 }})"></i><span class="truncate">{{ $name }}</span><span class="tabular-nums"><b>{{ $rows[$name] }}</b> <span class="inline-block w-9 text-right text-xs text-soft">{{ round($rows[$name] / $total * 100) }}%</span></span></li>
        @endforeach</ul>
    </div>@endif
</section>
