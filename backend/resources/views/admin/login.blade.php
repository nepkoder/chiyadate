<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title>Sign in · Chiya Date</title>
    <link rel="icon" href="{{ asset('mark.svg') }}">
    <link rel="preload" as="image" href="{{ asset('images/login.webp') }}">
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>
<div class="grid min-h-dvh grid-rows-[30vh_1fr] lg:grid-cols-[1.35fr_1fr] lg:grid-rows-none">
    <div class="relative overflow-hidden bg-side">
        <img src="{{ asset('images/login.webp') }}" alt="Friends raising clay cups of milk chiya together" class="absolute inset-0 size-full object-cover">
        <div class="absolute inset-0 bg-linear-to-t from-[#1f0f07]/90 via-[#1f0f07]/25 to-transparent"></div>
        <div class="absolute inset-x-0 bottom-0 p-5 text-white lg:p-12">
            <p class="font-display text-3xl/8 font-bold lg:text-6xl/15">Chiya. Guff.<br>Connection.</p>
            <p class="mt-2 hidden max-w-md text-lg/7 text-white/85 lg:block">Good company starts with a cup of tea.</p>
        </div>
    </div>
    <div class="grid place-items-center p-5">
        <form class="grid w-full max-w-90 gap-3.5" method="post" action="{{ route('admin.login.store') }}">
            @csrf
            <div class="mb-1"><img src="{{ asset('mark.svg') }}" alt="" class="size-13"><h1 class="mt-3 text-[28px]">Welcome back</h1><p class="text-soft">Sign in to look after Chiya Date.</p></div>
            <x-admin.field name="email" label="Email" type="email" autocomplete="username" class="min-h-10.5!" required autofocus />
            <x-admin.field name="password" label="Password" type="password" autocomplete="current-password" class="min-h-10.5!" required />
            <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button class="btn btn-main min-h-10.5">Sign in</button>
        </form>
    </div>
</div>
</body>
</html>
