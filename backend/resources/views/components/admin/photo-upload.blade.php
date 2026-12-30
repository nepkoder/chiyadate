{{-- Drag, drop or browse. Shows the picture before it is saved. --}}
@props(['name', 'label', 'current' => null, 'hint' => 'JPG, PNG or WebP, up to 5 MB'])
<div data-upload data-max="5242880">
    <div class="mb-1 font-semibold" id="{{ $name }}-label">{{ $label }}</div>
    <input class="peer sr-only" id="{{ $name }}" type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" aria-labelledby="{{ $name }}-label">
    <input type="hidden" name="remove_{{ $name }}" value="" data-remove>

    {{-- No picture yet --}}
    <label for="{{ $name }}" data-empty @if ($current) hidden @endif class="drop mb-0">
        <span class="grid size-11 place-items-center rounded-full bg-warn-bg text-tea"><x-lucide-image-up class="size-5.5" /></span>
        <span class="mt-2 font-semibold">Drop a photo here</span>
        <span class="font-normal text-soft">or <span class="text-tea underline">choose from your computer</span></span>
        <span class="mt-1 text-xs font-normal text-soft">{{ $hint }}</span>
    </label>

    {{-- Picture chosen or already saved --}}
    <div data-filled @if (! $current) hidden @endif class="overflow-hidden rounded-xl border border-line bg-sunk">
        <img data-preview src="{{ $current }}" alt="Preview" class="aspect-16/10 w-full object-cover">
        <div class="flex items-center gap-2 bg-card px-2.5 py-2">
            <div class="min-w-0 flex-1 leading-tight">
                <div data-file class="truncate text-[13px] font-semibold">{{ $current ? 'Current photo' : '' }}</div>
                <div data-size class="text-xs text-soft">{{ $current ? 'Shown in the app' : '' }}</div>
            </div>
            <label for="{{ $name }}" class="btn btn-sm mb-0"><x-lucide-refresh-cw class="i" /> Replace</label>
            <button type="button" class="btn btn-sm btn-bad" data-clear aria-label="Remove photo"><x-lucide-trash-2 class="i" /></button>
        </div>
    </div>
    <p data-problem class="mt-1 text-xs text-bad" role="alert">@error($name) {{ $message }} @enderror</p>
</div>
