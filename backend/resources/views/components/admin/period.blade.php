@props(['days', 'route'])
<nav class="tabs mb-0!" aria-label="Period">@foreach (\App\Services\InsightsService::PERIODS as $n)<a href="{{ route($route, ['days' => $n]) }}" @if ($days === $n) aria-current="page" @endif>Last {{ $n }} days</a>@endforeach</nav>
