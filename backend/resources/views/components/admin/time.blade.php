@props(['at', 'format' => 'j M Y, g:i a'])
@if ($at)<time class="whitespace-nowrap" datetime="{{ $at->toIso8601String() }}">{{ $at->timezone(config('chiya.timezone'))->format($format) }}</time>@else <span class="text-soft">Never</span>@endif
