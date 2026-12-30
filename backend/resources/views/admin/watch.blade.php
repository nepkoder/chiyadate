<x-admin.layout title="Watch list">
    <x-slot:actions><span class="text-soft">People with more than one warning sign come first</span></x-slot:actions>
    <section class="card">
        @if ($people->isEmpty()) <x-admin.empty title="Nobody to watch" icon="shield-check">People appear here when they are reported, blocked, or someone felt unsafe with them.</x-admin.empty>
        @else <div class="overflow-x-auto"><table class="whitespace-nowrap">
            <thead><tr><th>Person</th><th>Account</th><th class="text-right!">Felt unsafe</th><th class="text-right!">Reports</th><th class="text-right!">Blocked by</th><th class="text-right!">Meetups cancelled</th><th class="text-right!">Meetups</th><th>Joined</th><th>Last seen</th><th></th></tr></thead>
            <tbody>@foreach ($people as $user)<tr>
                <td><x-admin.person :user="$user" /></td><td><x-admin.status :value="$user->status" /></td>
                @foreach (['unsafe_count', 'reports_count', 'blocked_count'] as $sign)<td class="text-right tabular-nums">@if ($user->$sign)<span class="pill bad">{{ $user->$sign }}</span>@else<span class="text-soft">0</span>@endif</td>@endforeach
                <td class="text-right tabular-nums">{{ $user->cancelled_count }}</td><td class="text-right tabular-nums">{{ $user->meetups_count }}</td>
                <td><x-admin.time :at="$user->created_at" format="j M Y" /></td><td><x-admin.time :at="$user->last_active_at" format="j M, g:i a" /></td>
                <td class="text-right"><a class="btn btn-sm" data-drawer href="{{ route('admin.users.show', $user) }}">Review</a></td>
            </tr>@endforeach</tbody></table></div>{{ $people->links() }}
        @endif
    </section>
</x-admin.layout>
