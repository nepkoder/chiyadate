<x-admin.layout title="Messages">
    <x-slot:actions>@if ($average)<span class="text-soft">App rating <b class="text-ink">{{ number_format($average, 1) }} of 5</b> from {{ $ratings }} {{ Str::plural('rating', $ratings) }}</span>@endif</x-slot:actions>
    <form class="filters">
        <nav class="tabs mb-0!" aria-label="Show">@foreach (['' => 'New', 'done' => 'Done'] as $key => $name)<a href="{{ route('admin.messages.index', array_filter(['show' => $key, 'kind' => $kind?->value] + $range)) }}" @if ($done === ($key === 'done')) aria-current="page" @endif>{{ $name }}</a>@endforeach</nav>
        @if ($done)<input type="hidden" name="show" value="done">@endif
        <select name="kind" aria-label="Type" onchange="this.form.requestSubmit()"><option value="">Feedback and questions</option>@foreach (\App\Enums\MessageKind::cases() as $case)<option value="{{ $case->value }}" @selected($kind === $case)>{{ $case->label() }}</option>@endforeach</select>
        <div class="ml-auto"><x-admin.date-range label="Sent" :range="$range" /></div>
    </form>
    <section class="card">
        @if ($messages->isEmpty()) <x-admin.empty title="{{ $done ? 'Nothing here' : 'All caught up' }}" icon="inbox">Feedback and questions sent from the app land here.</x-admin.empty>
        @else <div class="overflow-x-auto"><table class="whitespace-nowrap">
            <thead><tr><th>ID</th><th>Type</th><th>From</th><th>About</th><th>Rating</th><th>Message</th><th>Answer to</th><th>Phone</th><th>Sent</th>@if ($done)<th>Done by</th><th>Done</th><th>Note</th>@endif<th></th></tr></thead>
            <tbody>@foreach ($messages as $row)
                <tr>
                    <td class="text-soft tabular-nums">#{{ $row->id }}</td>
                    <td><span @class(['pill', 'warn' => $row->kind === \App\Enums\MessageKind::Contact])>{{ $row->kind->label() }}</span></td>
                    <td>@if ($row->user)<x-admin.person :user="$row->user" />@else<b class="font-semibold">{{ $row->sender() }}</b> <span class="text-soft">not signed in</span>@endif</td>
                    <td>{{ $row->topicLabel() }}</td>
                    <td>@if ($row->rating)<span class="inline-flex text-tea" role="img" aria-label="{{ $row->rating }} of 5">@for ($i = 1; $i <= 5; $i++)<x-lucide-star class="size-4 {{ $i <= $row->rating ? 'fill-current' : 'opacity-35' }}" />@endfor</span>@else–@endif</td>
                    <td class="max-w-md min-w-60 whitespace-normal"><span class="line-clamp-2">{{ $row->message ?: '–' }}</span></td>
                    <td>@if ($row->replyTo())<a href="mailto:{{ $row->replyTo() }}">{{ $row->replyTo() }}</a>@else–@endif</td>
                    <td>{{ implode(' ', array_filter([ucfirst((string) $row->platform), $row->app_version])) ?: '–' }}</td>
                    <td><x-admin.time :at="$row->created_at" format="j M, g:i a" /></td>
                    @if ($done)<td>{{ $row->handler?->name ?? '–' }}</td><td><x-admin.time :at="$row->handled_at" format="j M, g:i a" /></td><td class="min-w-48 whitespace-normal">{{ $row->admin_note ?: '–' }}</td>@endif
                    <td class="text-right"><button class="btn btn-sm {{ $done ? '' : 'btn-main' }}" type="button" data-dialog="message-{{ $row->id }}">Open</button>
                        <dialog id="message-{{ $row->id }}"><form method="post" action="{{ route('admin.messages.update', $row) }}" class="grid gap-3 text-left whitespace-normal">@csrf @method('put')
                            <div><h2>{{ $row->topicLabel() }}</h2><p class="text-soft">{{ $row->kind->label() }} from {{ $row->sender() }}@if ($row->rating), {{ $row->rating }} of 5 stars @endif</p></div>
                            <p class="max-h-80 overflow-y-auto whitespace-pre-line">{{ $row->message ?: 'They left a rating without a text.' }}</p>
                            <x-admin.field name="admin_note" label="Note for other admins" as="textarea" maxlength="500" :value="$row->admin_note" />
                            <div class="flex flex-wrap justify-end gap-2">
                                @if ($row->replyTo())<a class="btn mr-auto" href="mailto:{{ $row->replyTo() }}?subject={{ rawurlencode('Chiya Date: '.$row->topicLabel()) }}"><x-lucide-mail class="i" /> Answer by email</a>@endif
                                <button class="btn" type="button" data-close>Close</button>
                                @if ($done)<button class="btn" name="done" value="0">Move back to new</button>@else<button class="btn btn-main" name="done" value="1">Mark as done</button>@endif
                            </div>
                        </form></dialog></td>
                </tr>@endforeach</tbody></table></div>{{ $messages->links() }}
        @endif
    </section>
</x-admin.layout>
