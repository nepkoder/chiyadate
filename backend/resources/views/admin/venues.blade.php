<x-admin.layout title="Chiya Spots">
    <div class="grid gap-3 lg:grid-cols-[minmax(0,3fr)_minmax(0,1fr)]">
        <section class="card">
            @if ($venues->isEmpty()) <x-admin.empty title="No Chiya Spots yet" icon="map-pin">Add public tea shops and cafes. People can pick them for meetups.</x-admin.empty>
            @else
                <div class="overflow-x-auto"><table>
                    <thead><tr><th>ID</th><th>Name and address</th><th>Description</th><th>Open</th><th class="text-right!">Invitations</th><th class="text-right!">Meetups</th><th>Status</th><th>Updated</th><th></th></tr></thead>
                    <tbody>@foreach ($venues as $row)<tr @class(['bg-sunk' => $venue->is($row)])>
                        <td class="text-soft tabular-nums">#{{ $row->id }}</td>
                        <td><span class="who whitespace-nowrap">@if ($row->photoUrl())<img class="face" src="{{ $row->photoUrl() }}" alt="">@else<span class="face"><x-lucide-coffee class="i" /></span>@endif<span><b class="block">{{ $row->name }}</b>@if ($row->map_url)<a class="text-xs" href="{{ $row->map_url }}" target="_blank" rel="noopener noreferrer" title="Open the map">{{ $row->address }}</a>@else<small>{{ $row->address }}</small>@endif</span></span></td>
                        <td class="min-w-36">{{ $row->description ?? '–' }}</td><td class="whitespace-nowrap">{{ $row->hours() ?? '–' }}</td>
                        <td class="text-right tabular-nums">{{ $row->invitations_count }}</td><td class="text-right tabular-nums">{{ $row->meetups_count }}</td>
                        <td><span @class(['pill', 'good' => $row->is_active])>{{ $row->is_active ? 'Shown' : 'Hidden' }}</span></td>
                        <td><x-admin.time :at="$row->updated_at" format="j M Y" /></td>
                        <td class="text-right whitespace-nowrap"><a class="btn btn-sm" href="{{ route('admin.venues.index', ['edit' => $row->id]) }}">Edit</a>
                            <form method="post" action="{{ route('admin.venues.destroy', $row) }}" class="inline" data-confirm="Remove {{ $row->name }}?">@csrf @method('delete')<button class="btn btn-sm btn-bad">Remove</button></form></td>
                    </tr>@endforeach</tbody>
                </table></div>
                {{ $venues->links() }}
            @endif
        </section>
        <form class="card grid content-start gap-3 p-3.5 max-lg:order-first" method="post" enctype="multipart/form-data" action="{{ $venue->exists ? route('admin.venues.update', $venue) : route('admin.venues.store') }}">
            @csrf @if ($venue->exists) @method('put') @endif
            <h2>{{ $venue->exists ? 'Edit '.$venue->name : 'Add new' }}</h2>
            <x-admin.field name="name" label="Name" :value="$venue->name" required maxlength="80" />
            <x-admin.field name="address" label="Address" hint="with the part of town" :value="$venue->address" required maxlength="160" />
            <x-admin.field name="description" label="Description" as="textarea" :value="$venue->description" maxlength="500" />
            <div class="grid grid-cols-2 gap-3">
                <x-admin.field name="opens_at" label="Opens" type="time" :value="$venue->clock('opens_at')" />
                <x-admin.field name="closes_at" label="Closes" type="time" :value="$venue->clock('closes_at')" />
            </div>
            <p class="-mt-1.5 text-xs text-soft">Nepal time. People can only plan meetups while the spot is open.</p>
            <x-admin.field name="map_url" label="Map link" type="url" :value="$venue->map_url" placeholder="https://maps.google.com/…" maxlength="255" />
            <x-admin.photo-upload name="photo" label="Photo" :current="$venue->photoUrl()" />
            <label class="check"><input type="checkbox" name="is_active" value="1" @checked($venue->is_active)> Show in the app</label>
            <div class="flex gap-2"><button class="btn btn-main">Save</button>@if ($venue->exists)<a class="btn" href="{{ route('admin.venues.index') }}">Cancel</a>@endif</div>
        </form>
    </div>
</x-admin.layout>
