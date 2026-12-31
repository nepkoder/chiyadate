<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MeetupStatus;
use App\Http\Resources\MeetupResource;
use App\Models\Meetup;
use App\Rules\CleanText;
use App\Rules\MeetupTime;
use App\Services\MeetupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MeetupController extends ApiController
{
    public function __construct(private readonly MeetupService $meetups) {}

    public function index(Request $request): JsonResponse
    {
        $status = $request->validate(['status' => ['required', Rule::enum(MeetupStatus::class)]])['status'];

        $page = Meetup::query()
            ->whereHas('participants', fn ($q) => $q->whereKey($request->user()->id))
            ->where('status', $status)
            ->with(MeetupResource::RELATIONS)
            ->orderBy('starts_at', $status === MeetupStatus::Upcoming->value ? 'asc' : 'desc')
            ->simplePaginate(20);

        return $this->page($page, MeetupResource::class);
    }

    public function show(Request $request, Meetup $meetup): JsonResponse
    {
        $this->authorizeFor($request, $meetup);

        return $this->ok($this->resource($meetup));
    }

    public function cancel(Request $request, Meetup $meetup): JsonResponse
    {
        $this->authorizeFor($request, $meetup);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:200', new CleanText]]);
        $this->meetups->cancel($meetup, $request->user(), $data['reason'] ?? null);

        return $this->ok($this->resource($meetup->refresh()), __('Meetup cancelled.'));
    }

    public function suggestTime(Request $request, Meetup $meetup): JsonResponse
    {
        $this->authorizeFor($request, $meetup);
        $data = $request->validate(['starts_at' => ['required', new MeetupTime]]);
        $this->meetups->suggestTime($meetup, $request->user(), $data['starts_at']);

        return $this->ok($this->resource($meetup->refresh()), __('New time suggested.'));
    }

    public function agreeToTime(Request $request, Meetup $meetup): JsonResponse
    {
        $this->authorizeFor($request, $meetup);
        $data = $request->validate(['starts_at' => ['required', 'date']]);
        $this->meetups->agreeToTime($meetup, $request->user(), $data['starts_at']);

        return $this->ok($this->resource($meetup->refresh()), __('New time agreed.'));
    }

    public function keepTime(Request $request, Meetup $meetup): JsonResponse
    {
        $this->authorizeFor($request, $meetup);
        $this->meetups->keepTime($meetup, $request->user());

        return $this->ok($this->resource($meetup->refresh()), __('The time stays the same.'));
    }

    public function feedback(Request $request, Meetup $meetup): JsonResponse
    {
        $this->authorizeFor($request, $meetup);
        $this->meetups->leaveFeedback($meetup, $request->user(), $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'felt_safe' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:300'],
        ]));

        return $this->ok($this->resource($meetup->refresh()), __('Thank you for your feedback.'));
    }

    private function authorizeFor(Request $request, Meetup $meetup): void
    {
        abort_unless($meetup->participants()->whereKey($request->user()->id)->exists(), 404);
    }

    private function resource(Meetup $meetup): MeetupResource
    {
        return new MeetupResource($meetup->load(MeetupResource::RELATIONS));
    }
}
