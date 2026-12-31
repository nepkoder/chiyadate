<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Purpose;
use App\Http\Resources\GuestPersonResource;
use App\Models\User;
use App\Services\DiscoveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Looking around without an account. Read only: every action needs a sign-in. */
class GuestController extends ApiController
{
    public function __construct(private readonly DiscoveryService $discovery) {}

    /** No gender or age filter here: they would give away what profiles keep private. */
    public function people(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'purpose' => ['nullable', Rule::enum(Purpose::class)],
            'interests' => ['nullable', 'array', 'max:10'],
            'interests.*' => ['integer'],
        ]);

        return $this->page($this->discovery->forGuests($filters), GuestPersonResource::class);
    }

    public function person(User $person): JsonResponse
    {
        abort_unless($this->discovery->guestsCanView($person), 404, __('This person is not available.'));

        return $this->ok(new GuestPersonResource($person->load(DiscoveryService::RELATIONS)));
    }
}
