<x-admin.layout title="People">
    <x-slot:actions><span class="text-soft">{{ number_format($users->total()) }} {{ Str::plural('person', $users->total()) }}</span> <a class="btn" data-download href="{{ route('admin.users.export', request()->only('search', 'status', 'verification', 'from', 'to')) }}"><x-lucide-download class="i" /> Export</a></x-slot:actions>
    <form class="filters">
        <input type="search" name="search" value="{{ $search }}" placeholder="Name or email" aria-label="Search people">
        <select name="status" aria-label="Status" data-submit>
            <option value="">All current accounts</option>
            @foreach (\App\Enums\UserStatus::cases() as $case) <option value="{{ $case->value }}" @selected($status === $case)>{{ ucfirst($case->value) }}</option> @endforeach
        </select>
        <select name="verification" aria-label="Verification" data-submit>
            <option value="">Verified or not</option>
            @foreach (\App\Enums\Verification::cases() as $case) <option value="{{ $case->value }}" @selected($verification === $case)>{{ $case->label() }}</option> @endforeach
        </select>
        <button class="btn">Search</button>
    </form>
    <section class="card">
        @if ($users->isEmpty())
            <x-admin.empty title="Nobody found" icon="users">People appear here after they sign in with Google.</x-admin.empty>
        @else
            <div class="overflow-x-auto"><table class="whitespace-nowrap">
                <thead><tr>
                    <th>ID</th><th>Name</th><th>Email</th><th>Status</th><th>Age</th><th>Gender</th><th>Looking for</th><th>Favourite Chiya</th><th>Profile</th><th>Verification</th>
                    <th class="text-right!">Sent</th><th class="text-right!">Received</th><th class="text-right!">Meetups</th><th class="text-right!">Reports</th><th>App language</th><th class="text-right!">Phones</th><th>Last seen</th><th>Joined</th>
                </tr></thead>
                <tbody>
                @foreach ($users as $user)
                    @php $p = $user->profile; @endphp
                    <tr>
                        <td class="text-soft tabular-nums">#{{ $user->id }}</td>
                        <td><x-admin.person :user="$user" /></td>
                        <td>{{ $user->trashed() ? '–' : $user->email }}</td>
                        <td><x-admin.status :value="$user->status" /></td>
                        <td class="tabular-nums">{{ $p?->age() ?? '–' }}</td>
                        <td>{{ $p?->gender->label() ?? '–' }}</td>
                        <td class="max-w-56 truncate" title="{{ $user->purposes()->map->label()->join(', ') }}">{{ $user->purposes()->map->label()->join(', ') ?: '–' }}</td>
                        <td>{{ $p?->favouriteTea?->name ?? '–' }}</td>
                        <td>{{ $user->hasCompletedProfile() ? 'Complete' : 'Not finished' }}</td>
                        <td><x-admin.status :value="$user->verification" /></td>
                        <td class="text-right tabular-nums">{{ $user->sent_count }}</td>
                        <td class="text-right tabular-nums">{{ $user->received_count }}</td>
                        <td class="text-right tabular-nums">{{ $user->meetups_count }}</td>
                        <td @class(['text-right tabular-nums', 'font-semibold text-bad' => $user->reports_count])>{{ $user->reports_count }}</td>
                        <td>{{ $user->locale === 'ne' ? 'Nepali' : 'English' }}</td>
                        <td class="text-right tabular-nums">{{ $user->device_tokens_count }}</td>
                        <td><x-admin.time :at="$user->last_active_at" format="j M, g:i a" /></td>
                        <td><x-admin.time :at="$user->created_at" format="j M Y" /></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            {{ $users->links() }}
        @endif
    </section>
</x-admin.layout>
