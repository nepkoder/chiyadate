@props(['name', 'label', 'hint' => null, 'value' => null, 'as' => 'input', 'bag' => 'default'])
<div>
    <label for="{{ $name }}">{{ $label }} @if ($hint)<span class="font-normal text-soft">{{ $hint }}</span>@endif</label>
    @if ($as === 'textarea')
        <textarea id="{{ $name }}" @if ($errors->getBag($bag)->has($name)) aria-invalid="true" @endif name="{{ $name }}" {{ $attributes }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" @if ($errors->getBag($bag)->has($name)) aria-invalid="true" @endif name="{{ $name }}" value="{{ $attributes->get('type') === 'password' ? '' : old($name, $value) }}" {{ $attributes }}>
    @endif
    @error($name, $bag) <p class="mt-0.5 text-xs text-bad">{{ $message }}</p> @enderror
</div>
