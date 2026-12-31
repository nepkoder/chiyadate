<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** What someone without an account may see: the same card, without the family name. */
class GuestPersonResource extends PersonResource
{
    public function toArray(Request $request): array
    {
        return ['name' => Str::before(trim($this->name), ' ')] + parent::toArray($request);
    }
}
