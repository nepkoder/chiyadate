{{-- One row per line of the daily log file. Set `full` to show every recorded field. --}}
@props(['entries', 'full' => false])
<div class="overflow-x-auto">
    <table class="whitespace-nowrap">
        <thead>
            <tr>
                <th>Time</th><th>Who</th>@if ($full)<th>Type</th><th>ID</th>@endif
                <th>Activity</th><th>About</th>@if ($full)<th class="text-right!">Record</th><th>Method</th><th>Request</th>@endif
                <th>Result</th>@if ($full)<th>Code</th><th>Problem</th><th class="text-right!">Took</th>@endif
                <th>Phone</th>@if ($full)<th>App</th><th>IP address</th>@endif
            </tr>
        </thead>
        <tbody>
        @foreach ($entries as $entry)
            @php
                $failed = ($entry['status'] ?? 200) >= 400;
                $isPerson = ($entry['actor'] ?? '') === 'user' && isset($entry['id']);
                $none = '<span class="text-soft">–</span>';
                $isGuest = ($entry['actor'] ?? '') === 'guest' && isset($entry['id']);
                [$about, $aboutId] = preg_match('/^(.*) \(([0-9a-z]{26})\)$/iu', $entry['about'] ?? '', $m) ? [$m[1], $m[2]] : [$entry['about'] ?? '', null];
            @endphp
            <tr>
                <td class="tabular-nums">{{ substr($entry['time'] ?? '', 11) }}</td>
                <td class="font-semibold">@if ($isPerson)<a class="text-ink" data-drawer href="{{ route('admin.users.show', $entry['id']) }}">{{ $entry['name'] }}</a>@elseif ($isGuest)<a class="text-ink" title="Everything this guest did on this day" href="{{ route('admin.activity.index', ['date' => substr($entry['time'], 0, 10), 'search' => $entry['id']]) }}">{{ $entry['name'] }}</a>@else{{ $entry['name'] ?? 'Not signed in' }}@endif</td>
                @if ($full)
                    <td>{{ ['user' => 'App user', 'admin' => 'Admin'][$entry['actor'] ?? ''] ?? 'Guest' }}</td>
                    <td class="font-mono text-xs text-soft">{!! isset($entry['id']) ? e($entry['id']) : $none !!}</td>
                @endif
                <td>{{ $entry['label'] ?? $entry['action'] ?? '' }}</td>
                <td>@if ($about !== '' && $aboutId)<a class="text-ink" data-drawer href="{{ route('admin.users.show', $aboutId) }}">{{ $about }}</a>@elseif ($about !== ''){{ $about }}@else{!! $none !!}@endif</td>
                @if ($full)
                    <td class="text-right tabular-nums">{!! isset($entry['record']) ? '#'.e($entry['record']) : $none !!}</td>
                    <td>{!! isset($entry['method']) ? e($entry['method']) : $none !!}</td>
                    <td class="max-w-72 truncate font-mono text-xs" title="{{ $entry['path'] ?? '' }}">{!! isset($entry['path']) ? e($entry['path']) : $none !!}</td>
                @endif
                <td><span @class(['pill', 'bad' => $failed, 'good' => ! $failed])>{{ $failed ? 'Failed' : 'OK' }}</span></td>
                @if ($full)
                    <td class="tabular-nums">{!! isset($entry['status']) ? e($entry['status']) : $none !!}</td>
                    <td class="max-w-80 truncate" title="{{ $entry['problem'] ?? '' }}">{!! isset($entry['problem']) ? e($entry['problem']) : $none !!}</td>
                    <td class="text-right tabular-nums">{!! isset($entry['ms']) ? e(number_format($entry['ms'])).' ms' : $none !!}</td>
                @endif
                <td>{!! isset($entry['platform']) ? e(['ios' => 'iPhone', 'iOS' => 'iPhone', 'android' => 'Android', 'web' => 'Web'][$entry['platform']] ?? $entry['platform']) : $none !!}</td>
                @if ($full)
                    <td>{!! isset($entry['app']) ? e($entry['app']) : $none !!}</td>
                    <td class="font-mono text-xs">{!! isset($entry['ip']) ? e($entry['ip']) : $none !!}</td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
