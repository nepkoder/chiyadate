@props(['user', 'detail' => null])
<a class="who" data-drawer href="{{ route('admin.users.show', $user) }}">
    <x-admin.face :user="$user" />
    <span><b>{{ $user->name }}</b>@if ($detail)<br><span class="text-xs text-soft">{{ $detail }}</span>@endif</span>
</a>
