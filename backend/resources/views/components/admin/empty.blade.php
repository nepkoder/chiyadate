@props(['title', 'icon' => 'coffee'])
<div class="px-4 py-9 text-center text-soft"><x-dynamic-component :component="'lucide-'.$icon" class="mx-auto mb-1 size-7 text-tea" /><h2 class="text-ink">{{ $title }}</h2><p>{{ $slot }}</p></div>
