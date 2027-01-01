<x-admin.layout title="Messages">
    <form class="filters">
        <nav class="tabs mb-0!" aria-label="Show">@foreach (['' => 'New', 'done' => 'Done'] as $key => $name)<a href="{{ route('admin.messages.index', array_filter(['show' => $key] + $range)) }}" @if ($done === ($key === 'done')) aria-current="page" @endif>{{ $name }}</a>@endforeach</nav>
        @if ($done)<input type="hidden" name="show" value="done">@endif
        <div class="ml-auto"><x-admin.date-range label="Sent" :range="$range" /></div>
    </form>
    <section class="card">
        @if ($messages->isEmpty()) <x-admin.empty title="{{ $done ? 'Nothing here' : 'All caught up' }}" icon="inbox">Questions sent with Contact us in the app land here.</x-admin.empty>
        @else <div class="overflow-x-auto"><table class="whitespace-nowrap">
            <thead><tr><th>ID</th><th>From</th><th>About</th><th>Message</th><th>Answer to</th><th>Phone</th><th>Sent</th>@if ($done)<th>Done by</th><th>Done</th><th>Note</th>@endif<th></th></tr></thead>
            <tbody>@foreach ($messages as $row)
                <tr>
                    <td class="text-soft tabular-nums">#{{ $row->id }}</td>
                    <td>@if ($row->user)<x-admin.person :user="$row->user" />@else<b class="font-semibold">{{ $row->sender() }}</b> <span class="text-soft">not signed in</span>@endif</td>
                    <td>{{ $row->topicLabel() }}</td>
                    <td class="max-w-md min-w-60 whitespace-normal"><span class="line-clamp-2">{{ $row->message }}</span></td>
                    <td>@if ($row->replyTo())<a href="mailto:{{ $row->replyTo() }}">{{ $row->replyTo() }}</a>@else–@endif</td>
                    <td>{{ implode(' ', array_filter([ucfirst((string) $row->platform), $row->app_version])) ?: '–' }}</td>
                    <td><x-admin.time :at="$row->created_at" format="j M, g:i a" /></td>
                    @if ($done)<td>{{ $row->handler?->name ?? '–' }}</td><td><x-admin.time :at="$row->handled_at" format="j M, g:i a" /></td><td class="min-w-48 whitespace-normal">{{ $row->admin_note ?: '–' }}</td>@endif
                    <td class="text-right"><button class="btn btn-sm {{ $done ? '' : 'btn-main' }}" type="button" data-dialog="message-{{ $row->id }}">Open</button>
                        <dialog id="message-{{ $row->id }}"><form method="post" action="{{ route('admin.messages.update', $row) }}" class="grid gap-3 text-left whitespace-normal">@csrf @method('put')
                            <div><h2>{{ $row->topicLabel() }}</h2><p class="text-soft">From {{ $row->sender() }}</p></div>
                            <p class="max-h-80 overflow-y-auto whitespace-pre-line">{{ $row->message }}</p>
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
