@php $me = auth('admin')->user(); @endphp
<x-admin.layout title="Admins">
    <div class="grid gap-3 lg:grid-cols-[minmax(0,3fr)_minmax(0,1fr)]">
        <section class="card overflow-x-auto"><table class="whitespace-nowrap">
            <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Last sign-in</th><th>Added</th><th></th></tr></thead>
            <tbody>@foreach ($admins as $admin)<tr>
                <td class="text-soft tabular-nums">#{{ $admin->id }}</td><td class="font-semibold"><span class="who"><span class="face">{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span>{{ $admin->name }} @if ($admin->is($me))<span class="pill good">You</span>@endif</span></td><td>{{ $admin->email }}</td>
                <td><x-admin.time :at="$admin->last_login_at" /></td><td><x-admin.time :at="$admin->created_at" format="j M Y" /></td>
                <td class="text-right">@if (! $admin->is($me))<form method="post" action="{{ route('admin.admins.destroy', $admin) }}" data-confirm="Remove {{ $admin->name }}? They can no longer sign in.">@csrf @method('delete')<button class="btn btn-sm btn-bad">Remove</button></form>@endif</td>
            </tr>@endforeach</tbody></table></section>
        <div class="grid content-start gap-3">
            <form class="card grid gap-3 p-3.5" method="post" action="{{ route('admin.admins.password') }}">@csrf @method('put')
                <h2>Change your password</h2>
                <x-admin.field name="current" label="Current password" type="password" autocomplete="current-password" bag="password" required />
                <x-admin.field name="new" label="New password" hint="8 characters or more" type="password" autocomplete="new-password" minlength="8" bag="password" required />
                <x-admin.field name="new_confirmation" label="New password again" type="password" autocomplete="new-password" bag="password" required />
                <div><button class="btn btn-main">Change password</button></div>
            </form>
            <form class="card grid gap-3 p-3.5" method="post" action="{{ route('admin.admins.store') }}">@csrf
                <h2>Add an admin</h2>
                <x-admin.field name="name" label="Name" bag="add" required maxlength="60" /><x-admin.field name="email" label="Email" type="email" bag="add" required />
                <x-admin.field name="password" label="Password" hint="8 characters or more" type="password" autocomplete="new-password" minlength="8" bag="add" required />
                <div><button class="btn btn-main">Add admin</button></div>
            </form>
        </div>
    </div>
</x-admin.layout>
