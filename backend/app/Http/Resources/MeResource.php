<?php

namespace App\Http\Resources;

use App\Enums\PhotoStatus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class MeResource extends JsonResource
{
    public const RELATIONS = ['profile', 'purposeRows', 'interests', 'teasToTry', 'latestPhoto', 'approvedPhoto'];

    public function toArray(Request $request): array
    {
        $p = $this->profile;

        return [
            'id' => $this->public_id,
            'name' => $this->name,
            'email' => $this->email,
            'google_photo_url' => $this->googlePhotoUrl(),
            'locale' => $this->locale,
            'profile_complete' => $this->hasCompletedProfile(),
            'verification' => ['status' => $this->verification, 'next' => $this->nextStep()],
            'has_location' => $p?->located_at !== null,
            'photo' => $this->latestPhoto ? [
                'url' => $this->latestPhoto->url(),
                'status' => $this->latestPhoto->status,
            ] : null,
            'profile' => $p ? [
                'birth_date' => $p->birth_date->toDateString(),
                'age' => $p->age(),
                'gender' => $p->gender,
                'bio' => $p->bio,
            ] : null,
            'interest_ids' => $this->interests->pluck('id'),
            'preferences' => [
                'purposes' => $this->purposes(),
                'meet_men' => $p->meet_men ?? true,
                'meet_women' => $p->meet_women ?? true,
                'meet_others' => $p->meet_others ?? true,
                'min_age' => $p->min_age ?? 18,
                'max_age' => $p->max_age ?? 99,
            ],
            'privacy' => [
                'is_discoverable' => $p->is_discoverable ?? true,
                'show_to_guests' => $p->show_to_guests ?? true,
                'allow_invitations' => $p->allow_invitations ?? true,
                'show_age' => $p->show_age ?? true,
            ],
            'teas' => [
                'favourite_id' => $p?->favourite_tea_id,
                'second_id' => $p?->second_tea_id,
                'to_try_ids' => $this->teasToTry->pluck('id'),
            ],
        ];
    }

    /** What this person still has to do to be verified: photo, face, or nothing. */
    private function nextStep(): ?string
    {
        $photo = $this->latestPhoto;

        return match (true) {
            $photo === null || $photo->status === PhotoStatus::Rejected => 'photo',
            $photo->status === PhotoStatus::Pending && $photo->face_check === null => 'face',
            ! $this->isVerified() && $photo->status === PhotoStatus::Approved => 'photo',
            default => null,
        };
    }
}
