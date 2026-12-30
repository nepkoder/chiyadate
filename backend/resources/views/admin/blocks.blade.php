<x-admin.layout title="Blocks">
    <nav class="tabs" aria-label="Show"><a href="{{ route('admin.blocks.index') }}" @if (! $repeated) aria-current="page" @endif>All</a><a href="{{ route('admin.blocks.index', ['show' => 'repeated']) }}" @if ($repeated) aria-current="page" @endif>Blocked more than once</a></nav>
    <section class="card">
        @if ($blocks->isEmpty()) <x-admin.empty title="No blocks here" icon="ban">When someone blocks another person, neither can see the other. Repeated blocks can be a warning sign.</x-admin.empty>
        @else <div class="overflow-x-auto"><table class="whitespace-nowrap">
            <thead><tr><th>ID</th><th>Blocked person</th><th>Their account</th><th class="text-right!">Times blocked</th><th class="text-right!">Reports about them</th><th>Blocked by</th><th>When</th></tr></thead>
            <tbody>@foreach ($blocks as $block)<tr>
                <td class="text-soft tabular-nums">#{{ $block->id }}</td><td><x-admin.person :user="$block->blocked" /></td><td><x-admin.status :value="$block->blocked->status" /></td>
                <td @class(['text-right tabular-nums', 'font-bold text-bad' => $block->times_blocked > 1])>{{ $block->times_blocked }}</td><td @class(['text-right tabular-nums', 'font-bold text-bad' => $block->blocked->reports_count])>{{ $block->blocked->reports_count }}</td>
                <td><x-admin.person :user="$block->blocker" /></td><td><x-admin.time :at="$block->created_at" /></td>
            </tr>@endforeach</tbody></table></div>{{ $blocks->links() }}
        @endif
    </section>
</x-admin.layout>
