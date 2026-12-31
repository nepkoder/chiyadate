@props(['title'])
@php
    $waiting = \App\Models\ProfilePhoto::query()->toReview()->count();
    $reports = \App\Models\Report::where('status', 'open')->count();
    $unsafe = \App\Models\MeetupFeedback::query()->needsCheck()->count();
    $messages = \App\Models\SupportMessage::whereNull('handled_at')->count();
    $nav = [
        ['admin.dashboard', [], 'Dashboard', 'layout-dashboard', null],
        ['admin.journeys', [], 'App flow', 'route', null],
        ['admin.activity.index', [], 'Activity log', 'scroll-text', null],
        'People',
        ['admin.users.index', [], 'People', 'users', null],
        ['admin.invitations', [], 'Invitations', 'mail', null],
        ['admin.meetups', [], 'Meetups', 'coffee', null],
        ['admin.push.create', [], 'Notifications', 'bell', null],
        ['admin.messages.index', [], 'Messages', 'inbox', $messages],
        'Safety',
        ['admin.photos.index', [], 'Photo review', 'image', $waiting],
        ['admin.photos.safety', [], 'Photo check', 'scan-face', null],
        ['admin.reports.index', [], 'Reports', 'flag', $reports],
        ['admin.feedback.index', [], 'Meetup feedback', 'star', $unsafe],
        ['admin.watch', [], 'Watch list', 'eye', null],
        ['admin.blocks.index', [], 'Blocks', 'ban', null],
        'App content',
        ['admin.venues.index', [], 'Chiya Spots', 'map-pin', null],
        ['admin.catalogue.index', ['teas'], 'Chiya Menu', 'leaf', null],
        ['admin.catalogue.index', ['topics'], 'Guff topics', 'message-circle', null],
        ['admin.features.index', [], 'Explore sections', 'toggle-right', null],
        ['admin.catalogue.index', ['interests'], 'Interests', 'heart', null],
        ['admin.legal.edit', ['terms'], 'Terms and privacy', 'file-text', null],
        'System',
        ['admin.admins.index', [], 'Admins', 'shield-check', null],
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · Chiya Date</title>
    <link rel="icon" href="{{ asset('mark.svg') }}">
    <link rel="manifest" href="{{ asset('admin.webmanifest') }}">
    <meta name="theme-color" content="#3a2115">
    <link rel="apple-touch-icon" href="{{ asset('images/icon-192.png') }}">
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    @livewireStyles
</head>
<body class="group/body" data-livewire>
<div class="min-h-screen md:grid md:grid-cols-[200px_minmax(0,1fr)]">
    <nav aria-label="Main" class="invisible fixed inset-y-0 left-0 z-20 flex w-56 -translate-x-full flex-col bg-side px-2.5 pt-3.5 text-side-ink transition group-[.nav-open]/body:visible group-[.nav-open]/body:translate-x-0 group-[.nav-open]/body:shadow-[0_0_0_100vmax_rgb(26_14_8/.5)] motion-reduce:transition-none md:visible md:sticky md:top-0 md:h-screen md:w-auto md:translate-x-0">
        <a href="{{ route('admin.dashboard') }}" class="mb-3 flex flex-none items-center gap-2.5 px-2 font-display text-lg font-bold text-white hover:no-underline"><img src="{{ asset('mark.svg') }}" alt="" class="size-7"> Chiya Date</a>
        <div class="side min-h-0 flex-1 overflow-y-auto pb-2">
        @foreach ($nav as $item)
            @if (is_string($item))
                <div class="px-2.5 pt-2.5 pb-0.5 text-xs opacity-65">{{ $item }}</div>
            @else
                @php
                    [$route, $params, $label, $icon, $count] = $item;
                    $section = preg_replace('/\.(index|create)$/', '', $route);
                    $current = $params ? ($route === 'admin.legal.edit' ? request()->routeIs($route) : request()->is('admin/lists/'.$params[0])) : request()->routeIs($route) || (request()->routeIs($section.'.*') && ! in_array(request()->route()->getName(), array_column(array_filter($nav, 'is_array'), 0), true));
                @endphp
                <a class="nav" data-title="{{ $label }}" href="{{ route($route, $params) }}" @if ($current) aria-current="page" @endif>
                    <x-dynamic-component :component="'lucide-'.$icon" class="i" /> {{ $label }}
                    @if ($count) <span class="ml-auto rounded-full bg-[#e07a1f] px-1.5 text-xs/4.5 font-semibold text-[#2a160b]">{{ $count }}</span> @endif
                </a>
            @endif
        @endforeach
        </div>
        <form method="post" action="{{ route('admin.logout') }}" data-confirm="Sign out of the admin panel?" data-yes="Sign out" data-reload class="flex-none border-t border-side-on py-2">
            @csrf
            <button class="nav w-full cursor-pointer"><x-lucide-log-out class="i" /> Sign out</button>
        </form>
    </nav>
    <main class="flex min-h-screen w-full min-w-0 flex-col px-3 py-3 lg:px-4">
        <div class="mb-2.5 flex min-h-8.5 flex-wrap items-center gap-2.5">
            <button class="btn md:hidden" data-menu type="button" aria-label="Open menu"><x-lucide-menu class="i" /></button>
            <h1>{{ $title }}</h1>
            @isset($actions) <div data-actions class="ml-auto flex flex-wrap items-center gap-2">{{ $actions }}</div> @endisset
        </div>
        @if (session('done')) <div class="flash" role="status"><x-lucide-circle-check class="i" /> {{ session('done') }}</div> @endif
        @if (session('problem')) <div class="flash bad" role="alert"><x-lucide-circle-alert class="i" /> {{ session('problem') }}</div> @endif
        @if ($errors->any()) <div class="flash bad" role="alert"><x-lucide-circle-alert class="i" /> {{ $errors->first() }}</div> @endif
        <div class="page">{{ $slot }}</div>
    </main>
</div>
<dialog id="drawer" aria-label="Person details">
    <div class="sticky top-0 z-20 h-0"><div class="absolute top-2 right-3 flex gap-1.5"><a class="btn btn-sm" data-full href="#"><x-lucide-maximize-2 class="i" /> Full page</a><button class="btn btn-sm px-1.5!" type="button" data-close aria-label="Close details"><x-lucide-x class="i" /></button></div></div>
    <div data-body></div>
</dialog>
{{-- The shape of a person's details, shown while they load. --}}
<template id="drawer-loading">
    <div role="status" aria-label="Loading details">
        <div class="loading-line"></div>
        <div class="bone h-28 rounded-none!"></div>
        <div class="px-4">
            <div class="-mt-11 w-fit rounded-2xl bg-card p-1"><div class="bone size-22 rounded-2xl!"></div></div>
            <div class="bone mt-3 h-6 w-48"></div><div class="bone mt-2 h-4 w-64"></div>
            <div class="mt-4 grid grid-cols-4 gap-2">@for ($i = 0; $i < 4; $i++)<div class="bone h-14"></div>@endfor</div>
            <div class="mt-5 flex gap-2 border-b border-line pb-3">@for ($i = 0; $i < 4; $i++)<div class="bone h-5 w-20"></div>@endfor</div>
            @for ($i = 0; $i < 7; $i++)<div class="flex items-center gap-3 border-b border-line py-3"><div class="bone size-8 rounded-full!"></div><div class="grid flex-1 gap-1.5"><div class="bone h-3.5 w-1/3"></div><div class="bone h-3.5 w-2/3"></div></div></div>@endfor
        </div>
    </div>
</template>
{{-- Outline of the next table page. --}}
<template id="table-loading">
    <div data-placeholder role="status" aria-label="Loading" class="flex flex-1 flex-col">
        <div class="mb-3 flex gap-2"><div class="bone h-8.5 w-44"></div><div class="bone h-8.5 w-36"></div><div class="bone h-8.5 w-20"></div></div>
        <div class="card flex-1 overflow-hidden px-3.5">
            @for ($row = 0; $row < 14; $row++)<div class="flex h-11.25 items-center gap-6 border-b border-line last:border-0"><div class="bone h-3.5 w-8"></div><div class="bone size-8 flex-none rounded-full!"></div>@foreach ([28, 40, 20, 32, 24, 36, 20, 28] as $width)<div class="bone h-3.5 flex-1 max-md:nth-[n+5]:hidden" style="max-width:{{ $width * 5 }}px"></div>@endforeach</div>@endfor
        </div>
    </div>
</template>
<template id="failed"><div class="flash bad" role="alert"><x-lucide-circle-alert class="i" /> This could not be saved. Check your connection, then look whether the change is there before trying again.</div></template>
<dialog id="confirm" aria-labelledby="confirm-text">
    <div class="flex gap-3"><span class="grid size-10 flex-none place-items-center rounded-full bg-warn-bg text-tea"><x-lucide-circle-alert class="size-5" /></span><p id="confirm-text" class="self-center text-[15px]/6 font-semibold"></p></div>
    <div class="mt-4 flex justify-end gap-2"><button class="btn" type="button" data-close>Cancel</button><button class="btn btn-main" type="button" data-yes>Continue</button></div>
</dialog>
@livewireScripts
</body>
</html>
