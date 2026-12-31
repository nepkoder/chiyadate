<?php

namespace App\Http\Resources;

use App\Models\Meetup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Meetup */
class MeetupResource extends JsonResource
{
    public const RELATIONS = ['participants.profile', 'participants.approvedPhoto', 'venue', 'feedback'];

    public function toArray(Request $request): array
    {
        $me = $request->user();
        $mine = $this->feedback->firstWhere('user_id', $me->id); // feedback stays private to its author

        return [
            'id' => $this->id,
            'people' => PersonResource::collection($this->participants->where('id', '!=', $me->id)->values()),
            'purpose' => $this->purpose,
            'status' => $this->status,
            'starts_at' => $this->starts_at->toIso8601ZuluString(),
            'can_change_time' => $this->canMove(),
            'new_time' => $this->hasNewTime()
                ? ['starts_at' => $this->new_starts_at->toIso8601ZuluString(), 'by_me' => $this->new_time_by === $me->id]
                : null,
            'venue_name' => $this->venue_name,
            'venue' => $this->venue ? new VenueResource($this->venue) : null,
            'cancelled_by_me' => $this->cancelled_by === $me->id,
            'cancel_reason' => $this->cancel_reason,
            'feedback' => $mine ? ['rating' => $mine->rating, 'felt_safe' => $mine->felt_safe, 'note' => $mine->note] : null,
        ];
    }
}
