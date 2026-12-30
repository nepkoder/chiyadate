<x-admin.layout title="Meetup feedback">
    <x-slot:actions>@if ($average)<span class="text-soft">Average <b class="text-ink">{{ number_format($average, 1) }} of 5</b>, <b class="text-ink">{{ round($safe * 100) }}%</b> felt safe</span>@endif</x-slot:actions>
    <form class="filters">
        <nav class="tabs mb-0!" aria-label="Show">@foreach (['' => 'All', 'unsafe' => 'Did not feel safe', 'low' => '1 or 2 stars'] as $key => $name)<a href="{{ route('admin.feedback.index', array_filter(['show' => $key] + $range)) }}" @if ($show === $key) aria-current="page" @endif>{{ $name }}</a>@endforeach</nav>
        @if ($show)<input type="hidden" name="show" value="{{ $show }}">@endif
        <div class="ml-auto"><x-admin.date-range label="Written" :range="$range" /></div>
    </form>
    <section class="card">
        @if ($feedback->isEmpty()) <x-admin.empty title="No feedback here" icon="star">After a meetup, each person can privately rate it. Only admins see this.</x-admin.empty>
        @else <div class="overflow-x-auto"><table class="whitespace-nowrap">
            <thead><tr><th>ID</th><th>From</th><th>About</th><th>Rating</th><th>Felt safe</th><th>Note</th><th>Purpose</th><th>Place</th><th>Met on</th><th>Written</th><th></th></tr></thead>
            <tbody>@foreach ($feedback as $row)
                @php $other = $row->meetup->participants->firstWhere('id', '!=', $row->user_id); $open = ! $row->felt_safe && ! $row->checked_at; @endphp
                <tr @class(['bg-bad-bg/50' => $open])>
                    <td class="text-soft tabular-nums">#{{ $row->id }}</td><td><x-admin.person :user="$row->user" /></td><td>@if ($other)<x-admin.person :user="$other" />@else–@endif</td>
                    <td><span class="inline-flex text-tea" role="img" aria-label="{{ $row->rating }} of 5">@for ($i = 1; $i <= 5; $i++)<x-lucide-star class="size-4 {{ $i <= $row->rating ? 'fill-current' : 'opacity-35' }}" />@endfor</span></td>
                    <td><span @class(['pill', 'good' => $row->felt_safe, 'bad' => ! $row->felt_safe])>{{ $row->felt_safe ? 'Yes' : 'No' }}</span></td>
                    <td class="min-w-60 whitespace-normal">{{ $row->note ?: '–' }}</td><td>{{ $row->meetup->purpose->label() }}</td><td>{{ $row->meetup->venue_name }}</td>
                    <td><x-admin.time :at="$row->meetup->starts_at" format="D j M, g:i a" /></td><td><x-admin.time :at="$row->created_at" format="j M, g:i a" /></td>
                    <td class="text-right">@if ($open)<form method="post" action="{{ route('admin.feedback.check', $row) }}">@csrf<button class="btn btn-sm"><x-lucide-check class="i" /> Mark as checked</button></form>@elseif ($row->checked_at)<span class="text-xs text-soft">Checked <x-admin.time :at="$row->checked_at" format="j M" /></span>@endif</td>
                </tr>@endforeach</tbody></table></div>{{ $feedback->links() }}
        @endif
    </section>
</x-admin.layout>
