<x-admin.layout title="Notifications">
    <div class="mb-3 grid flex-none! gap-3 lg:grid-cols-[minmax(0,3fr)_minmax(0,1fr)]">
        <form class="card grid content-start gap-3 p-3.5" method="post" action="{{ route('admin.push.store') }}" data-confirm="Send this message now? It cannot be taken back.">
            @csrf
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label for="audience">Who gets it</label><select id="audience" name="audience" data-audience>@foreach ($audiences as $key => $label)<option value="{{ $key }}" @selected(old('audience', $email ? 'person' : 'all') === $key)>{{ $label }}</option>@endforeach</select></div>
                <div data-for="person" hidden><x-admin.field name="email" label="Their email" type="email" :value="$email" /></div>
            </div>
            <div class="grid gap-3 lg:grid-cols-2"><div class="grid content-start gap-3">
            <x-admin.field name="title" label="Title" required maxlength="60" />
            <x-admin.field name="body" label="Message" as="textarea" required maxlength="180" />
            </div><div class="grid content-start gap-3">
            <x-admin.field name="title_ne" label="Title in Nepali" hint="for people using the app in Nepali" maxlength="60" lang="ne" />
            <x-admin.field name="body_ne" label="Message in Nepali" as="textarea" maxlength="180" lang="ne" />
            </div></div>
            <div><button class="btn btn-main"><x-lucide-send class="i" /> Send notification</button></div>
        </form>
        <section class="card grid content-start gap-3 p-3.5">
            <div><h2>How it arrives</h2><p class="text-soft">Members find it in the app's bell and get a push message. Guests only get the push message, if they allowed it on their phone.</p></div>
            <dl class="facts"><dt>Push service</dt><dd>@if ($configured)<span class="pill good">Connected</span>@else<span class="pill bad">Not set up</span>@endif</dd><dt>Phones of members</dt><dd>{{ number_format($memberPhones) }}</dd><dt>Phones of guests</dt><dd>{{ number_format($guestPhones) }}</dd></dl>
            <p class="text-xs text-soft">Invitations, answers, new times, cancellations, reminders and photo reviews send their own notifications automatically.</p>
        </section>
    </div>
    <section class="card"><header class="card-head"><h2>Sent before</h2></header>
        @if ($sent->isEmpty()) <x-admin.empty title="Nothing sent yet" icon="bell">Messages you send are listed here.</x-admin.empty>
        @else <div class="overflow-x-auto"><table><thead><tr><th>Sent</th><th>To</th><th class="text-right!">People</th><th>Title</th><th>Message</th><th>By</th></tr></thead><tbody>@foreach ($sent as $row)<tr><td><x-admin.time :at="$row->created_at" /></td><td class="whitespace-nowrap">{{ $row->audience }}</td><td class="text-right tabular-nums">{{ $row->people }}</td><td class="font-semibold">{{ $row->title }}</td><td>{{ $row->body }}</td><td>{{ $row->admin?->name ?? '–' }}</td></tr>@endforeach</tbody></table></div>{{ $sent->links() }} @endif
    </section>
</x-admin.layout>
