<?php

namespace App\Http\Resources;

use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Venue */
class VenueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'description' => $this->description,
            'opens_at' => $this->clock('opens_at'),
            'closes_at' => $this->clock('closes_at'),
            'map_url' => $this->map_url,
            'photo_url' => $this->photoUrl(),
        ];
    }
}
