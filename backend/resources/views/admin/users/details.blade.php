{{-- Shared by the side drawer (tabs) and the full page (everything side by side). --}}
@php
    $p = $user->profile;
    $facts = [
        'Personal' => [
            ['cake', 'Age', $p ? $p->age().', born '.$p->birth_date->format('j M Y') : null],
            ['user-round', 'Gender', $p?->gender->label()],
            ['coffee', 'Favourite Chiya', $p?->favouriteTea?->name],
        ],
        'Meeting preferences' => $p ? [
            ['users', 'Wants to meet', collect(['Men' => $p->meet_men, 'Women' => $p->meet_women, 'Others' => $p->meet_others])->filter()->keys()->join(', ')],
            ['sliders-horizontal', 'Age range', $p->min_age.' to '.$p->max_age],
            ['eye', 'In Discover', $p->is_discoverable ? 'Visible' : 'Hidden'],
            ['globe', 'Without sign-in', $p->is_discoverable && $p->show_to_guests ? 'Visible to guests' : 'Hidden from guests'],
            ['mail', 'Invitations', $p->allow_invitations ? 'Accepting' : 'Turned off'],
            ['calendar-days', 'Age on profile', $p->show_age ? 'Shown' : 'Hidden'],
        ] : [],
        'Account' => [
            ['mail', 'Email', $user->trashed() ? 'Removed' : $user->email],
            ['smartphone', 'App language', $user->locale === 'ne' ? 'Nepali' : 'English'],
            ['calendar-plus', 'Joined', $user->created_at?->timezone(config('chiya.timezone'))->format('j M Y, g:i a')],
            ['map-pin', 'Area (shared by them)', $p?->located_at ? $p->latitude.', '.$p->longitude.' on '.$p->located_at->timezone(config('chiya.timezone'))->format('j M Y') : null, $p?->located_at ? 'https://www.google.com/maps?z=13&q='.$p->latitude.','.$p->longitude : null],
            ['clock', 'Last seen', $user->last_active_at?->timezone(config('chiya.timezone'))->format('j M Y, g:i a')],
            ['fingerprint', 'User ID', $user->public_id],
        ],
    ];
    $tabs = ['profile' => ['Profile', null], 'meetups' => ['Meetups', $meetups->count()], 'reports' => ['Reports', $reports->count()], 'journey' => ['App visits', $sessions->count()], 'activity' => ['Today', count($activity)]];
@endphp
<div class="person">
    <img src="{{ asset('images/cover.jpg') }}" alt="" class="h-28 w-full object-cover">
    <div class="px-4">
        <div class="flex items-end gap-3">
            <span class="-mt-11 flex-none rounded-2xl bg-card p-1"><x-admin.face :user="$user" big /></span>
            @if ($user->isActive())
                <div class="ml-auto flex gap-2 pt-2.5">
                    <a class="btn btn-main" href="{{ route('admin.push.create', ['email' => $user->email]) }}"><x-lucide-bell class="i" /> Notify</a>
                    <a class="btn" href="{{ route('admin.activity.index', ['search' => $user->public_id]) }}"><x-lucide-scroll-text class="i" /> Full activity</a>
                </div>
            @elseif ($user->status === \App\Enums\UserStatus::Suspended)
                <form class="ml-auto pt-2.5" method="post" action="{{ route('admin.users.reactivate', $user) }}">@csrf <button class="btn btn-main"><x-lucide-rotate-ccw class="i" /> Reactivate</button></form>
            @endif
        </div>
        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1">
            <h2 class="text-[22px]/7">{{ $user->name }}</h2><x-admin.status :value="$user->status" />
            @if ($user->isVerified())<span class="pill good"><x-lucide-badge-check class="size-3.5" /> Verified</span>@elseif (! $user->trashed())<a href="{{ route('admin.photos.index', $user->verification->value === 'none' ? ['show' => 'unfinished'] : []) }}"><x-admin.status :value="$user->verification" /></a>@endif
        </div>
        <p class="text-soft">{{ collect([$p?->age(), $p?->gender->label()])->filter()->join(', ') ?: 'Profile not finished' }}@if ($user->last_active_at), seen {{ $user->last_active_at->diffForHumans() }}@endif</p>
        @if ($user->suspended_reason)<p class="mt-2 flex items-center gap-2 rounded-lg bg-bad-bg px-3 py-2 text-bad"><x-lucide-circle-alert class="i" /> Suspended: {{ $user->suspended_reason }}</p>@endif

        <dl class="mt-3 grid grid-cols-4 divide-x divide-line rounded-xl border border-line text-center">
            @foreach ([['Invites sent', $sent], ['Received', $received], ['Meetups', $meetups->count()], ['Reports', $reports->count()]] as [$name, $count])
                <div class="flex flex-col-reverse py-1.5"><dt class="text-xs text-soft">{{ $name }}</dt><dd @class(['font-display text-xl/6 font-bold', 'text-bad' => $name === 'Reports' && $count])>{{ $count }}</dd></div>
            @endforeach
        </dl>
    </div>

    <div class="person-tabs" role="tablist" aria-label="Details">
        @foreach ($tabs as $key => [$name, $count])
            <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $name }}@if ($count) <span>{{ $count }}</span>@endif</button>
        @endforeach
    </div>

    <div class="person-panels">
        <div role="tabpanel" id="panel-profile" aria-labelledby="tab-profile" class="on">
            <blockquote class="rounded-xl bg-warn-bg/60 px-3.5 py-2.5 text-[15px]/6">{{ $p?->bio ?: 'Nothing written about themselves yet.' }}</blockquote>
            <div class="mt-3 grid grid-cols-2 gap-3">
                <div><h3>Looking for</h3>@forelse ($user->purposes() as $purpose)<span class="tag">{{ $purpose->label() }}</span>@empty<span class="text-soft">Not chosen yet</span>@endforelse</div>
                <div><h3>Interests</h3>@forelse ($user->interests as $interest)<span class="tag">{{ $interest->name }}</span>@empty<span class="text-soft">None yet</span>@endforelse</div>
            </div>
            @foreach (array_filter($facts) as $title => $rows)
                <h3 class="mt-3">{{ $title }}</h3>
                <dl class="grid grid-cols-2 gap-x-3 gap-y-2.5 rounded-xl border border-line p-3">
                    @foreach ($rows as $row)
                        @php [$icon, $name, $value] = $row; @endphp
                        <div @class(['flex min-w-0 items-start gap-2.5', 'col-span-2' => $name === 'User ID'])>
                            <span class="grid size-8 flex-none place-items-center rounded-lg bg-sunk text-tea"><x-dynamic-component :component="'lucide-'.$icon" class="i" /></span>
                            <div class="min-w-0 leading-tight"><dt class="text-xs text-soft">{{ $name }}</dt><dd class="font-semibold wrap-anywhere">@if ($row[3] ?? null)<a href="{{ $row[3] }}" target="_blank" rel="noopener noreferrer">{{ $value }}</a>@else{{ $value ?: 'Not given' }}@endif</dd></div>
                        </div>
                    @endforeach
                </dl>
            @endforeach
            @if ($user->isActive() && $user->isVerified() && $user->approvedPhoto)
                <button type="button" class="btn mt-3" data-dialog="take-back"><x-lucide-shield-x class="i" /> Take back the photo approval</button>
                <dialog id="take-back"><x-admin.reject-photo :photo="$user->approvedPhoto" /></dialog>
            @endif
            @if ($user->isActive())
                <details class="mt-3 rounded-xl border border-bad/35"><summary class="flex cursor-pointer items-center gap-2 px-3 py-2 font-semibold text-bad"><x-lucide-ban class="i" /> Suspend this account</summary>
                    <form class="grid gap-2 px-3 pt-1 pb-3" method="post" action="{{ route('admin.users.suspend', $user) }}">@csrf
                        <p class="text-soft">They are signed out, and their open invitations and meetups are closed.</p>
                        <x-admin.field name="reason" label="Reason" hint="only admins see this" required maxlength="255" />
                        <div><button class="btn btn-main">Suspend {{ $user->name }}</button></div>
                    </form></details>
            @endif
        </div>

        <div role="tabpanel" id="panel-meetups" aria-labelledby="tab-meetups">
            <h3 class="only-page">Meetups</h3>
            @forelse ($meetups as $meetup)
                @php $other = $meetup->participants->firstWhere('id', '!=', $user->id); @endphp
                <div class="row">
                    @if ($other)<x-admin.face :user="$other" />@endif
                    <div class="min-w-0 flex-1 leading-snug"><b>{{ $other?->name ?? 'Deleted account' }}</b> <span class="text-soft">for {{ $meetup->purpose->label() }}</span>
                        <div class="truncate text-[13px] text-soft"><x-admin.time :at="$meetup->starts_at" format="D j M, g:i a" /> at {{ $meetup->venue_name }}</div></div>
                    <x-admin.status :value="$meetup->status" />
                </div>
            @empty <x-admin.empty title="No meetups yet">Confirmed meetups appear here.</x-admin.empty> @endforelse
        </div>

        <div role="tabpanel" id="panel-reports" aria-labelledby="tab-reports">
            <h3 class="only-page">Reports about them</h3>
            @forelse ($reports as $report)
                <div class="row items-start!">
                    <span class="grid size-8 flex-none place-items-center rounded-full bg-bad-bg text-bad"><x-lucide-flag class="i" /></span>
                    <div class="min-w-0 flex-1 leading-snug"><b>{{ $report->reason->label() }}</b> <span class="text-soft">from {{ $report->reporter->name }}</span>
                        <div class="text-[13px] text-soft">{{ $report->details ?: 'No details written.' }}</div></div>
                    <x-admin.status :value="$report->status" />
                </div>
            @empty <x-admin.empty title="No reports" icon="shield-check">Nobody has reported this person.</x-admin.empty> @endforelse
        </div>

        <div role="tabpanel" id="panel-journey" aria-labelledby="tab-journey">
            <h3 class="only-page">App visits</h3>
            @forelse ($sessions as $visit)
                <details class="border-b border-line py-2 last:border-0" @if ($loop->first) open @endif>
                    <summary class="flex cursor-pointer items-center gap-2"><b><x-admin.time :at="$visit['started']" format="D j M, g:i a" /></b><span class="ml-auto text-[13px] text-soft">{{ $visit['events']->where('name', 'screen')->count() }} screens in {{ \App\Services\JourneyService::time($visit['seconds']) }}</span></summary>
                    <ol class="mt-2 ml-1.5 border-l-2 border-line">@foreach ($visit['events'] as $e)
                        <li class="relative flex items-baseline gap-2 py-0.5 pl-4 text-[13px]"><i @class(['absolute top-2 -left-1.25 size-2 rounded-full ring-2 ring-card', 'bg-tea' => $e['name'] === 'screen', 'bg-soft/50' => $e['name'] !== 'screen'])></i><span @class(['font-semibold' => $e['name'] === 'screen'])>{{ $e['label'] }}</span>@if ($e['detail'])<span class="text-soft">{{ $e['detail'] }}</span>@endif<x-admin.time :at="$e['at']" format="g:i:s a" /></li>
                    @endforeach</ol>
                </details>
            @empty <x-admin.empty title="No app visits recorded" icon="route">Every screen they open in the app will be listed here.</x-admin.empty> @endforelse
        </div>

        <div role="tabpanel" id="panel-activity" aria-labelledby="tab-activity">
            <h3 class="only-page">Activity today</h3>
            @forelse ($activity as $entry)
                <div class="row"><span class="w-16 flex-none text-[13px] text-soft tabular-nums">{{ substr($entry['time'], 11) }}</span><b class="min-w-0 flex-1">{{ $entry['label'] }}</b><span class="truncate text-[13px] text-soft">{{ Str::before($entry['about'] ?? '', ' (') }}</span></div>
            @empty <x-admin.empty title="Quiet today" icon="scroll-text">Open the full activity to see earlier days.</x-admin.empty> @endforelse
        </div>
    </div>
</div>
