<x-admin.layout title="Explore sections">
    <section class="card">
        <table><thead><tr><th>Section</th><th>Now</th><th class="text-right">Show in the app as</th></tr></thead><tbody>
            @foreach ($features as $feature)
                <tr><td><div class="flex items-center gap-3.5 py-1"><img src="{{ asset('images/features/'.str_replace(['chiya_', 'guff_', '_chiya'], '', $feature->key).'.jpg') }}" alt="" class="h-18 w-28 rounded-lg object-cover"><div><b class="text-[15px]">{{ $feature->name }}</b><br><span class="text-soft">{{ $feature->description }}</span></div></div></td><td><x-admin.status :value="$feature->status" /></td>
                    <td class="text-right"><form method="post" action="{{ route('admin.features.update', $feature) }}">@csrf @method('put')
                        <select name="status" data-submit aria-label="Status of {{ $feature->name }}" class="w-auto!">
                            <option value="hidden" @selected($feature->status->value === 'hidden')>Hidden</option><option value="soon" @selected($feature->status->value === 'soon')>Coming soon</option>
                            @if ($feature->is_built)<option value="live" @selected($feature->status->value === 'live')>Live</option>@endif
                        </select></form></td></tr>
            @endforeach
        </tbody></table>
    </section>
</x-admin.layout>
