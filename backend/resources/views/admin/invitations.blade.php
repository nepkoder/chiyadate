<x-admin.layout title="Invitations">
    <x-slot:actions><span class="text-soft">{{ number_format($invitations->total()) }} in total</span> <a class="btn" data-download href="{{ route('admin.invitations.export', request()->only('search', 'status', 'from', 'to')) }}"><x-lucide-download class="i" /> Export</a></x-slot:actions>
    <form class="filters">
        <nav class="tabs mb-0!" aria-label="Status">
            <a href="{{ route('admin.invitations', array_filter($range)) }}" @if (! $status) aria-current="page" @endif>All</a>
            @foreach (\App\Enums\InvitationStatus::cases() as $case) <a href="{{ route('admin.invitations', ['status' => $case->value] + array_filter($range)) }}" @if ($status === $case) aria-current="page" @endif>{{ ucfirst($case->value) }}</a> @endforeach
        </nav>
        @if ($status) <input type="hidden" name="status" value="{{ $status->value }}"> @endif
        <div class="ml-auto"><x-admin.date-range label="Sent" :range="$range" /></div>
    </form>
    <section class="card">
        @if ($invitations->isEmpty()) <x-admin.empty title="No invitations here" icon="mail">Invitations sent in the app are listed here.</x-admin.empty>
        @else
            <div class="overflow-x-auto"><table class="whitespace-nowrap">
                <thead><tr><th>ID</th><th>From</th><th>To</th><th>Purpose</th><th>Status</th><th>Waiting for</th><th>Proposed time</th><th class="text-right!">Times offered</th><th>Place</th><th>Address</th><th>Note</th><th>Sent</th><th>Answered</th><th>Expires</th><th>Meetup</th></tr></thead>
                <tbody>@foreach ($invitations as $invitation)<tr>
                    <td class="text-soft tabular-nums">#{{ $invitation->id }}</td>
                    <td><x-admin.person :user="$invitation->sender" /></td>
                    <td><x-admin.person :user="$invitation->recipient" /></td>
                    <td>{{ $invitation->purpose->label() }}</td>
                    <td><x-admin.status :value="$invitation->status" /></td>
                    <td>{{ match ($invitation->awaiting_user_id) { null => '–', $invitation->sender_id => $invitation->sender->name, default => $invitation->recipient->name } }}</td>
                    <td><x-admin.time :at="$invitation->starts_at" format="D j M, g:i a" /></td>
                    <td class="text-right tabular-nums">{{ $invitation->proposals_count }}</td>
                    <td>{{ $invitation->venue_name }}</td>
                    <td>{{ $invitation->venue?->address ?? '–' }}</td>
                    <td class="max-w-64 truncate" title="{{ $invitation->message }}">{{ $invitation->message ?: '–' }}</td>
                    <td><x-admin.time :at="$invitation->created_at" format="j M, g:i a" /></td>
                    <td>@if ($invitation->responded_at)<x-admin.time :at="$invitation->responded_at" format="j M, g:i a" />@else<span class="text-soft">Not yet</span>@endif</td>
                    <td><x-admin.time :at="$invitation->expires_at" format="j M, g:i a" /></td>
                    <td>@if ($invitation->meetup)<x-admin.status :value="$invitation->meetup->status" />@else<span class="text-soft">–</span>@endif</td>
                </tr>@endforeach</tbody>
            </table></div>
            {{ $invitations->links() }}
        @endif
    </section>
</x-admin.layout>
