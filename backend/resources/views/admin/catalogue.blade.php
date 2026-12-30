<x-admin.layout :title="$title">
    <x-slot:actions><span class="text-soft">{{ $shownIn }}</span></x-slot:actions>
    <div class="grid gap-3 lg:grid-cols-[minmax(0,3fr)_minmax(0,1fr)]">
        <section class="card overflow-x-auto"><table>
            <thead><tr><th>ID</th><th>Name</th><th>Nepali</th>@if ($described)<th>{{ $list === 'topics' ? 'Opening question' : 'Description' }}</th><th>In Nepali</th>@endif
                @foreach ($counts as $label)<th class="text-right!">{{ $label }}</th>@endforeach<th class="text-right!">Order</th><th>Status</th><th>Updated</th><th></th></tr></thead>
            <tbody>@foreach ($items as $item)<tr @class(['bg-sunk' => $editing?->is($item)])>
                <td class="text-soft tabular-nums">#{{ $item->id }}</td><td class="font-semibold whitespace-nowrap">@if ($list === 'teas')<span class="who">@if ($item->photoUrl())<img src="{{ $item->photoUrl() }}" alt="" loading="lazy" class="h-10 w-14 rounded-lg object-cover">@else<span class="grid h-10 w-14 place-items-center rounded-lg bg-sunk text-tea"><x-lucide-coffee class="i" /></span>@endif {{ $item->name }}</span>@else{{ $item->name }}@endif</td><td lang="ne" class="whitespace-nowrap">{{ $item->name_ne ?? '–' }}</td>
                @if ($described)<td>{{ $item->description ?? '–' }}</td><td lang="ne">{{ $item->description_ne ?? '–' }}</td>@endif
                @foreach ($counts as $relation => $label)<td class="text-right tabular-nums">{{ $item->{Str::snake($relation).'_count'} }}</td>@endforeach
                <td class="text-right tabular-nums">{{ $item->sort_order }}</td>
                <td><span @class(['pill', 'good' => $item->is_active])>{{ $item->is_active ? 'Shown' : 'Hidden' }}</span></td>
                <td><x-admin.time :at="$item->updated_at" format="j M Y" /></td>
                <td class="text-right whitespace-nowrap"><a class="btn btn-sm" href="{{ route('admin.catalogue.index', [$list, 'edit' => $item->id]) }}">Edit</a>
                    <form method="post" action="{{ route('admin.catalogue.destroy', [$list, $item->id]) }}" class="inline" data-confirm="Remove {{ $item->name }}? It also disappears from people's profiles. To keep it there, hide it instead.">@csrf @method('delete')<button class="btn btn-sm btn-bad">Remove</button></form></td>
            </tr>@endforeach</tbody>
        </table></section>
        <form class="card grid content-start gap-3 p-3.5 max-lg:order-first" method="post" enctype="multipart/form-data" action="{{ $editing ? route('admin.catalogue.update', [$list, $editing->id]) : route('admin.catalogue.store', $list) }}">
            @csrf @if ($editing) @method('put') @endif
            <h2>{{ $editing ? 'Edit '.$editing->name : 'Add new' }}</h2>
            <x-admin.field name="name" label="Name" :value="$editing?->name" required maxlength="60" />
            <x-admin.field name="name_ne" label="Name in Nepali" :value="$editing?->name_ne" maxlength="60" lang="ne" />
            @if ($described)
                <x-admin.field name="description" :label="$list === 'topics' ? 'Opening question' : 'Description'" :value="$editing?->description" maxlength="160" />
                <x-admin.field name="description_ne" :label="$list === 'topics' ? 'Opening question in Nepali' : 'Description in Nepali'" :value="$editing?->description_ne" maxlength="160" lang="ne" />
            @endif
            @if ($list === 'teas') <x-admin.photo-upload name="photo" label="Photo" :current="$editing?->photoUrl()" /> @endif
            <x-admin.field name="sort_order" label="Order" hint="small numbers come first" type="number" min="0" max="999" :value="$editing?->sort_order ?? $items->count()" required />
            <label class="check"><input type="checkbox" name="is_active" value="1" @checked($editing?->is_active ?? true)> Show in the app</label>
            <div class="flex flex-wrap items-center gap-2"><button class="btn btn-main">Save</button>@if ($editing)<a class="btn" href="{{ route('admin.catalogue.index', $list) }}">Cancel</a>@endif</div>
        </form>
    </div>
</x-admin.layout>
