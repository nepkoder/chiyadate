<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Gender;
use App\Enums\Purpose;
use App\Enums\ReportReason;
use App\Http\Resources\PersonResource;
use App\Models\Block;
use App\Models\User;
use App\Services\DiscoveryService;
use App\Services\SafetyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PeopleController extends ApiController
{
    public function __construct(private readonly DiscoveryService $discovery, private readonly SafetyService $safety) {}

    public function discover(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'purpose' => ['nullable', Rule::enum(Purpose::class)],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'interests' => ['nullable', 'array', 'max:10'],
            'interests.*' => ['integer'],
            'min_age' => ['nullable', 'integer', 'min:18', 'max:99'],
            'max_age' => ['nullable', 'integer', 'min:18', 'max:99'],
            'invitable' => ['nullable', 'boolean'],
        ]);

        return $this->page($this->discovery->people($request->user(), $filters), PersonResource::class);
    }

    public function show(Request $request, User $person): JsonResponse
    {
        abort_unless($this->discovery->canView($request->user(), $person), 404, __('This person is not available.'));
        $person->load(DiscoveryService::RELATIONS);
        $this->discovery->attachStates($request->user(), collect([$person]));

        return $this->ok(new PersonResource($person));
    }

    public function blocked(Request $request): JsonResponse
    {
        $people = Block::query()->where('blocker_id', $request->user()->id)
            ->with(['blocked.profile', 'blocked.approvedPhoto'])->latest('id')->get()->pluck('blocked')
            ->reject(fn (User $u) => $u->trashed())->values();

        return $this->ok(PersonResource::collection($people));
    }

    public function block(Request $request, User $person): JsonResponse
    {
        abort_if($person->is($request->user()), 422);
        $this->safety->block($request->user(), $person);

        return $this->ok(message: __('Blocked. You will not see each other again.'));
    }

    public function unblock(Request $request, User $person): JsonResponse
    {
        $this->safety->unblock($request->user(), $person);

        return $this->ok(message: __('Unblocked.'));
    }

    public function report(Request $request, User $person): JsonResponse
    {
        abort_if($person->is($request->user()), 422);
        $data = $request->validate([
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'details' => ['nullable', 'string', 'max:500'],
            'meetup_id' => ['nullable', 'integer', Rule::exists('meetup_user', 'meetup_id')->where('user_id', $request->user()->id)],
        ]);
        $this->safety->report($request->user(), $person, $data);

        return $this->ok(message: __('Thank you. Our team will review this.'), status: 201);
    }
}
