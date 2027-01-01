@use('App\Models\LegalPage')
@php
    $ne = $language === 'ne';
    $others = array_diff($inApp ? ['terms', 'privacy'] : array_keys(LegalPage::TITLES), [$key]);
    $keep = array_filter(['theme' => $theme, 'app' => $inApp ? 1 : null]);
@endphp
<!doctype html>
<html lang="{{ $language }}" @if ($theme) data-theme="{{ $theme }}" @endif @if ($inApp) data-app @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ LegalPage::TITLES[$key][$language] }} · Chiya Date</title>
    <link rel="icon" href="{{ asset('mark.svg') }}">
    @vite('resources/css/legal.css')
</head>
<body>
    @unless ($inApp) <header><div><img src="{{ asset('mark.svg') }}" alt=""> Chiya Date</div></header> @endunless
    <main>
        @unless ($inApp) <h1>{{ LegalPage::TITLES[$key][$language] }}</h1> @endunless
        <p class="date">{{ $ne ? 'पछिल्लो परिवर्तन:' : 'Last updated:' }} {{ $page->updated_at->tz('Asia/Kathmandu')->locale($language)->translatedFormat('j F Y') }}</p>
        {!! $page->html($language) !!}
        <h2>{{ $ne ? 'हामीलाई लेख्नुहोस्' : 'Write to us' }}</h2>
        <p><a href="mailto:{{ config('chiya.support_email') }}">{{ config('chiya.support_email') }}</a></p>
        <nav class="links">
            @foreach ($others as $other) <a href="{{ route('legal', [$other, 'lang' => $language] + $keep) }}">{{ LegalPage::TITLES[$other][$language] }}</a> @endforeach
            @unless ($inApp) <a href="{{ route('legal', [$key, 'lang' => $ne ? 'en' : 'ne'] + $keep) }}" lang="{{ $ne ? 'en' : 'ne' }}">{{ $ne ? 'English' : 'नेपाली' }}</a> @endunless
        </nav>
    </main>
</body>
</html>
