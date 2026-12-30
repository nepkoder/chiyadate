<?php

namespace App\Http\Resources;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Invitation */
class InvitationResource extends JsonResource
{
    public const RELATIONS = [
        'sender.profile', 'sender.approvedPhoto', 'recipient.profile', 'recipient.approvedPhoto',
        'venue', 'proposals', 'meetup:id,invitation_id',
    ];

    public function toArray(Request $request): array
    {
        $me = $request->user();
        $open = $this->isOpen();

        return [
            'id' => $this->id,
            'is_mine' => $this->sender_id === $me->id,
            'person' => new PersonResource($this->otherPerson($me)),
            'purpose' => $this->purpose,
            // Show "expired" straight away, even before the scheduler stores it.
            'status' => $this->status === InvitationStatus::Pending && ! $open ? InvitationStatus::Expired : $this->status,
            'starts_at' => $this->starts_at->toIso8601ZuluString(),
            'first_starts_at' => $this->proposals->first()?->starts_at->toIso8601ZuluString(),
            'time_changed' => $this->proposals->count() > 1,
            'venue_name' => $this->venue_name,
            'venue' => $this->venue ? new VenueResource($this->venue) : null,
            'message' => $this->message,
            'expires_at' => $this->expires_at->toIso8601ZuluString(),
            'can_answer' => $open && $this->awaiting_user_id === $me->id,
            'can_withdraw' => $open && $this->sender_id === $me->id,
            'meetup_id' => $this->meetup?->id,
        ];
    }
}
