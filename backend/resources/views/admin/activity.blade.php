<x-admin.layout title="Activity log">
    <x-slot:actions>
        @if ($hasFile) <a data-download class="btn" href="{{ route('admin.activity.download', $date) }}"><x-lucide-download class="i" /> Download this day</a> @endif
    </x-slot:actions>
    <form class="filters">
        <input type="date" name="date" value="{{ $date }}" max="{{ $today }}" aria-label="Day" data-submit>
        <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Name, ID or IP" aria-label="Search">
        <select name="action" aria-label="Activity" data-submit>
            <option value="">All activities</option>
            @foreach ($actions as $key => $label) <option value="{{ $key }}" @selected($filters['action'] === $key)>{{ $label }}</option> @endforeach
        </select>
        <select name="actor" aria-label="Who" data-submit>
            <option value="">Everyone</option>
            @foreach (['user' => 'App users', 'admin' => 'Admins', 'guest' => 'Not signed in'] as $key => $label) <option value="{{ $key }}" @selected($filters['actor'] === $key)>{{ $label }}</option> @endforeach
        </select>
        <label class="check"><input type="checkbox" name="failed" value="1" @checked($filters['failed']) data-submit> Failed only</label>
        <button class="btn">Search</button>
    </form>
    <section class="card">
        <header class="card-head">
            <h2>{{ \Carbon\Carbon::parse($date)->format('l, j F Y') }}</h2><span class="text-soft">{{ number_format($entries->total()) }} activities</span>
        </header>
        @if ($entries->isEmpty()) <x-admin.empty title="Nothing to show" icon="scroll-text">{{ $hasFile ? 'No activity matches these filters.' : 'No activity was recorded on this day.' }}</x-admin.empty>
        @else <x-admin.log-table :entries="$entries" full /> @endif
        {{ $entries->links() }}
    </section>
    <p class="mt-3 text-xs text-soft">Read from <code>storage/logs/activity/activity-{{ $date }}.log</code>. Times are Nepal time. Files are kept for {{ config('chiya.activity.keep_days') }} days.</p>
</x-admin.layout>
