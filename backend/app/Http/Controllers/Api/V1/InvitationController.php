<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Purpose;
use App\Http\Resources\InvitationResource;
use App\Http\Resources\MeetupResource;
use App\Models\Invitation;
use App\Models\User;
use App\Rules\CleanText;
use App\Rules\MeetupTime;
use App\Services\InvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvitationController extends ApiController
{
    public function __construct(private readonly InvitationService $invitations) {}

    public function index(Request $request): JsonResponse
    {
        $box = $request->validate(['box' => ['required', Rule::in(['received', 'sent'])]])['box'];

        $page = Invitation::query()
            ->where($box === 'sent' ? 'sender_id' : 'recipient_id', $request->user()->id)
            ->with(InvitationResource::RELATIONS)
            // Open ones that need an answer come first.
            ->orderByRaw("status = 'pending' and expires_at > ? desc", [now()])
            ->latest('id')
            ->simplePaginate(20);

        return $this->page($page, InvitationResource::class);
    }

    public function show(Request $request, Invitation $invitation): JsonResponse
    {
        $this->authorizeFor($request, $invitation);

        return $this->ok($this->resource($invitation));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'person_id' => ['required', 'string'],
            'purpose' => ['required', Rule::enum(Purpose::class)],
            'starts_at' => ['required', new MeetupTime],
            'venue_id' => ['required', 'integer', Rule::exists('venues', 'id')->where('is_active', true)],
            'message' => ['nullable', 'string', 'max:200', new CleanText],
        ]);
        $person = User::query()->where('public_id', $data['person_id'])->firstOrFail();
        $request->route()->setParameter('person', $person); // so the activity log names them

        $invitation = $this->invitations->send($request->user(), $person, $data);

        return $this->ok($this->resource($invitation), __('Invitation sent.'), 201);
    }

    public function accept(Request $request, Invitation $invitation): JsonResponse
    {
        $this->authorizeFor($request, $invitation);
        $meetup = $this->invitations->accept($invitation, $request->user());

        return $this->ok(new MeetupResource($meetup->load(MeetupResource::RELATIONS)), __('Your Chiya is confirmed.'));
    }

    public function decline(Request $request, Invitation $invitation): JsonResponse
    {
        $this->authorizeFor($request, $invitation);
        $this->invitations->decline($invitation, $request->user());

        return $this->ok($this->resource($invitation->refresh()), __('Invitation declined.'));
    }

    public function suggest(Request $request, Invitation $invitation): JsonResponse
    {
        $this->authorizeFor($request, $invitation);
        $data = $request->validate(['starts_at' => ['required', new MeetupTime]]);
        $this->invitations->suggestTime($invitation, $request->user(), $data['starts_at']);

        return $this->ok($this->resource($invitation->refresh()), __('New time suggested.'));
    }

    public function withdraw(Request $request, Invitation $invitation): JsonResponse
    {
        $this->authorizeFor($request, $invitation);
        $this->invitations->withdraw($invitation, $request->user());

        return $this->ok($this->resource($invitation->refresh()), __('Invitation withdrawn.'));
    }

    private function authorizeFor(Request $request, Invitation $invitation): void
    {
        abort_unless($invitation->involves($request->user()), 404);
        $request->route()->setParameter('person', $invitation->otherPerson($request->user()));
    }

    private function resource(Invitation $invitation): InvitationResource
    {
        return new InvitationResource($invitation->load(InvitationResource::RELATIONS));
    }
}
