<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What other people may see. Gender, exact birth date, email and
 * unreviewed photos are never part of it.
 *
 * @mixin User
 */
class PersonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Whoever was blocked still has the name in old invitations and meetups, to report them, but nothing else.
        $hidden = $this->resource->hidesFrom($request->user());
        $profile = $hidden ? null : $this->profile;

        return [
            'id' => $this->public_id,
            'name' => $this->trashed() ? __('Deleted user') : $this->name,
            'is_available' => $this->isActive() && $this->isVerified() && ! $this->trashed(),
            'photo_url' => $hidden ? null : $this->approvedPhoto?->url(),
            'age' => $profile?->show_age ? $profile->age() : null,
            'bio' => $profile?->bio,
            'accepts_invitations' => (bool) $profile?->allow_invitations && ! ($this->getAttributes()['invite_later'] ?? false),
            'purposes' => $this->whenLoaded('purposeRows', fn () => $this->purposes()),
            'interests' => $this->whenLoaded('interests', fn () => $hidden ? [] : $this->interests->map(fn ($i) => ['id' => $i->id, 'name' => $i->label()])),
            'favourite_tea' => $profile?->relationLoaded('favouriteTea') ? $profile->favouriteTea?->label() : null,
            'connection' => $this->when(isset($this->getAttributes()['connection']), fn () => $this->connection),
        ];
    }
}
