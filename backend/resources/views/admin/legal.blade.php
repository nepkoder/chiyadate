@use('App\Models\LegalPage')
<x-admin.layout title="Terms and privacy">
    <nav class="tabs" aria-label="Page">@foreach (Arr::only(LegalPage::TITLES, LegalPage::EDITED) as $name => $titles)<a href="{{ route('admin.legal.edit', $name) }}" @if ($name === $key) aria-current="page" @endif>{{ $titles['en'] }}</a>@endforeach</nav>
    <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_400px]">
        <form class="card grid content-start gap-3 p-3.5" method="post" action="{{ route('admin.legal.update', $key) }}">
            @csrf @method('put')
            <p class="text-soft">Start a heading with <code>##</code> and a list line with <code>-</code>. Put <code>**</code> around words to make them bold.</p>
            <div class="grid gap-3 xl:grid-cols-2">
                <x-admin.field name="body_en" label="English" as="textarea" :value="$page->body_en" required maxlength="20000" class="h-[calc(100vh-260px)] min-h-80 leading-relaxed" />
                <x-admin.field name="body_ne" label="Nepali" as="textarea" :value="$page->body_ne" required maxlength="20000" lang="ne" class="h-[calc(100vh-260px)] min-h-80 leading-relaxed" />
            </div>
            <div class="flex flex-wrap items-center gap-3"><button class="btn btn-main">Publish</button><span class="text-soft">People see the new text at once.</span></div>
        </form>
        <section class="card flex flex-col p-3.5">
            <h2>What people see</h2>
            <p class="mb-2 break-all"><a href="{{ route('legal', $key) }}" target="_blank" rel="noopener">{{ route('legal', $key) }}</a></p>
            <iframe src="{{ route('legal', [$key, 'theme' => 'light']) }}" title="{{ LegalPage::TITLES[$key]['en'] }}" class="min-h-125 w-full flex-1 rounded-lg border border-line"></iframe>
        </section>
    </div>
</x-admin.layout>
