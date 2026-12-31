<x-admin.layout title="Meetups">
    <x-slot:actions><span class="text-soft">{{ number_format($meetups->total()) }} in total</span> <a class="btn" data-download href="{{ route('admin.meetups.export', request()->only('search', 'status', 'from', 'to')) }}"><x-lucide-download class="i" /> Export</a></x-slot:actions>
    <form class="filters">
        <nav class="tabs mb-0!" aria-label="Status">
            <a href="{{ route('admin.meetups', array_filter($range)) }}" @if (! $status) aria-current="page" @endif>All</a>
            @foreach (\App\Enums\MeetupStatus::cases() as $case) <a href="{{ route('admin.meetups', ['status' => $case->value] + array_filter($range)) }}" @if ($status === $case) aria-current="page" @endif>{{ ucfirst($case->value) }}</a> @endforeach
        </nav>
        @if ($status) <input type="hidden" name="status" value="{{ $status->value }}"> @endif
        <div class="ml-auto"><x-admin.date-range label="Meetup day" :range="$range" future /></div>
    </form>
    <section class="card">
        @if ($meetups->isEmpty()) <x-admin.empty title="No meetups here">A meetup is created when someone accepts an invitation.</x-admin.empty>
        @else
            <div class="overflow-x-auto"><table class="whitespace-nowrap">
                <thead><tr><th>ID</th><th>People</th><th></th><th>Purpose</th><th>Status</th><th>When</th><th>Place</th><th>Address</th><th>Reminders sent</th><th>Cancelled by</th><th>Reason</th><th class="text-right!">Rating</th><th>Felt safe</th><th>Feedback</th><th>Confirmed</th></tr></thead>
                <tbody>@foreach ($meetups as $meetup)<tr>
                    <td class="text-soft tabular-nums">#{{ $meetup->id }}</td>
                    @foreach ($meetup->participants->take(2) as $person)<td><x-admin.person :user="$person" /></td>@endforeach
                    <td>{{ $meetup->purpose->label() }}</td>
                    <td><x-admin.status :value="$meetup->status" /></td>
                    <td><x-admin.time :at="$meetup->starts_at" format="D j M, g:i a" />@if ($meetup->hasNewTime())<div class="text-xs text-soft">{{ $meetup->newTimeBy?->name }} suggests <x-admin.time :at="$meetup->new_starts_at" format="D j M, g:i a" /></div>@endif</td>
                    <td>{{ $meetup->venue_name }}</td>
                    <td>{{ $meetup->venue?->address ?? '–' }}</td>
                    <td>{{ collect(['Day before' => $meetup->day_reminder_at, '2 hours' => $meetup->hour_reminder_at])->filter()->keys()->join(', ') ?: 'None' }}</td>
                    <td>{{ $meetup->canceller?->name ?? '–' }}</td>
                    <td class="max-w-56 truncate" title="{{ $meetup->cancel_reason }}">{{ $meetup->cancel_reason ?: '–' }}</td>
                    <td class="text-right tabular-nums">{{ $meetup->feedback->isEmpty() ? '–' : number_format($meetup->feedback->avg('rating'), 1).' / 5' }}</td>
                    <td>@if ($meetup->feedback->isEmpty())<span class="text-soft">–</span>@elseif ($meetup->feedback->every('felt_safe'))<span class="pill good">Yes</span>@else<span class="pill bad">No</span>@endif</td>
                    <td class="max-w-72 truncate" title="{{ $meetup->feedback->map(fn ($f) => $f->user->name.': '.$f->note)->join(' | ') }}">{{ $meetup->feedback->filter->note->map(fn ($f) => $f->user->name.': '.$f->note)->join(' | ') ?: '–' }}</td>
                    <td><x-admin.time :at="$meetup->created_at" format="j M, g:i a" /></td>
                </tr>@endforeach</tbody>
            </table></div>
            {{ $meetups->links() }}
        @endif
    </section>
</x-admin.layout>
