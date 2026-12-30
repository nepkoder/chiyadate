<x-admin.layout title="Reports">
    <nav class="tabs" aria-label="Report status">
        @foreach (\App\Enums\ReportStatus::cases() as $case) <a href="{{ route('admin.reports.index', ['status' => $case->value]) }}" @if ($status === $case) aria-current="page" @endif>{{ ucfirst($case->value) }}</a> @endforeach
    </nav>
    <section class="card">
        @if ($reports->isEmpty()) <x-admin.empty title="Nothing here" icon="flag">Reports from the app land here so you can act on them.</x-admin.empty>
        @else
            <div class="overflow-x-auto"><table>
                <thead><tr><th>ID</th><th>Reason</th><th>Person reported</th><th>Their status</th><th class="text-right!">Reports on them</th><th>Reported by</th><th>Details</th><th>Meetup</th><th>Received</th><th>Status</th>
                    @if ($status === \App\Enums\ReportStatus::Open)<th></th>@else<th>Closed by</th><th>Closed</th><th>Note</th>@endif</tr></thead>
                <tbody>@foreach ($reports as $report)<tr>
                    <td class="text-soft tabular-nums">#{{ $report->id }}</td>
                    <td class="font-semibold whitespace-nowrap">{{ $report->reason->label() }}</td>
                    <td class="whitespace-nowrap"><x-admin.person :user="$report->reported" /></td>
                    <td><x-admin.status :value="$report->reported->status" /></td>
                    <td class="text-right tabular-nums">{{ $report->reported->reports_count }}</td>
                    <td class="whitespace-nowrap"><x-admin.person :user="$report->reporter" /></td>
                    <td class="min-w-64 whitespace-pre-line">{{ $report->details ?: '–' }}</td>
                    <td class="tabular-nums">{{ $report->meetup_id ? '#'.$report->meetup_id : '–' }}</td>
                    <td><x-admin.time :at="$report->created_at" format="j M, g:i a" /></td>
                    <td><x-admin.status :value="$report->status" /></td>
                    @if ($status === \App\Enums\ReportStatus::Open)
                        <td class="text-right"><button class="btn btn-sm btn-main" type="button" data-dialog="report-{{ $report->id }}">Decide</button>
                            <dialog id="report-{{ $report->id }}"><form method="post" action="{{ route('admin.reports.update', $report) }}" class="grid gap-3 text-left whitespace-normal">@csrf @method('put')
                                <div><h2>{{ $report->reason->label() }}: {{ $report->reported->name }}</h2><p class="text-soft">{{ $report->details ?: 'No details were given.' }}</p></div>
                                <x-admin.field name="admin_note" label="Note for other admins" as="textarea" maxlength="500" />
                                <div class="flex flex-wrap justify-end gap-2"><button class="btn" name="decision" value="dismiss">Dismiss</button><button class="btn" name="decision" value="action">Mark as handled</button><button class="btn btn-bad" name="decision" value="suspend">Suspend account</button><button class="btn" type="button" data-close>Close</button></div>
                            </form></dialog></td>
                    @else
                        <td>{{ $report->handler?->name ?? '–' }}</td><td><x-admin.time :at="$report->handled_at" format="j M, g:i a" /></td><td class="min-w-48">{{ $report->admin_note ?: '–' }}</td>
                    @endif
                </tr>@endforeach</tbody>
            </table></div>
            {{ $reports->links() }}
        @endif
    </section>
</x-admin.layout>
