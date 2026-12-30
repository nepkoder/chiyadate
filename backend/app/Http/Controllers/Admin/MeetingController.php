<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InvitationStatus;
use App\Enums\MeetupStatus;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Meetup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MeetingController extends Controller
{
    use ExportsCsv, FiltersByDate;

    public function invitations(Request $request): View
    {
        return view('admin.invitations', [
            'status' => InvitationStatus::tryFrom((string) $request->query('status')),
            'range' => $this->dateRange($request),
            'invitations' => $this->invitationQuery($request)->paginate(25)->withQueryString(),
        ]);
    }

    public function meetups(Request $request): View
    {
        return view('admin.meetups', [
            'status' => MeetupStatus::tryFrom((string) $request->query('status')),
            'range' => $this->dateRange($request),
            'meetups' => $this->meetupQuery($request)->paginate(25)->withQueryString(),
        ]);
    }

    public function exportInvitations(Request $request): StreamedResponse
    {
        return $this->csv('invitations', $this->invitationQuery($request), fn (Invitation $i) => [
            'ID' => $i->id, 'From' => $i->sender->name, 'To' => $i->recipient->name, 'Purpose' => $i->purpose->label(), 'Status' => $i->status->value,
            'Proposed time' => $i->starts_at, 'Place' => $i->venue_name, 'Address' => $i->venue?->address, 'Time changes' => max(0, $i->proposals_count - 1),
            'Sent' => $i->created_at, 'Answered' => $i->responded_at,
        ]);
    }

    public function exportMeetups(Request $request): StreamedResponse
    {
        return $this->csv('meetups', $this->meetupQuery($request), fn (Meetup $m) => [
            'ID' => $m->id, 'People' => $m->participants->pluck('name')->join(' and '), 'Purpose' => $m->purpose->label(), 'Status' => $m->status->value,
            'When' => $m->starts_at, 'Place' => $m->venue_name, 'Address' => $m->venue?->address, 'Cancelled by' => $m->canceller?->name,
            'Reason' => $m->cancel_reason, 'Average rating' => $m->feedback->avg('rating'), 'Confirmed' => $m->created_at,
        ]);
    }

    private function invitationQuery(Request $request): Builder
    {
        $status = InvitationStatus::tryFrom((string) $request->query('status'));

        return Invitation::query()->with(['sender.approvedPhoto', 'recipient.approvedPhoto', 'venue', 'meetup'])->withCount('proposals')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->tap(fn ($q) => $this->whereInRange($q, 'created_at', $this->dateRange($request)))
            ->latest('id');
    }

    private function meetupQuery(Request $request): Builder
    {
        $status = MeetupStatus::tryFrom((string) $request->query('status'));

        return Meetup::query()->with(['participants.approvedPhoto', 'canceller', 'feedback.user', 'venue'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->tap(fn ($q) => $this->whereInRange($q, 'starts_at', $this->dateRange($request)))
            ->latest('starts_at')->latest('id');
    }
}
