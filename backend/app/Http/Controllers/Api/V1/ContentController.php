<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\NotificationResource;
use App\Http\Resources\VenueResource;
use App\Models\Invitation;
use App\Models\Meetup;
use App\Models\Venue;
use App\Services\CatalogueService;
use App\Services\InvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentController extends ApiController
{
    public function catalogue(CatalogueService $catalogue): JsonResponse
    {
        return $this->ok($catalogue->all() + ['support_email' => config('chiya.support_email'), 'stores' => config('chiya.stores')]);
    }

    public function spots(Request $request): JsonResponse
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:60']]);

        $spots = Venue::query()->where('is_active', true)
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where('name', 'like', '%'.addcslashes($s, '%_\\').'%'))
            ->orderBy('name')
            ->simplePaginate(20);

        return $this->page($spots, VenueResource::class);
    }

    public function notifications(Request $request): JsonResponse
    {
        return $this->page($request->user()->notifications()->simplePaginate(20), NotificationResource::class);
    }

    public function readNotifications(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $this->ok();
    }

    /** Small counters for the bell and the tabs where somebody waits for an answer. */
    public function badges(Request $request, InvitationService $invitations): JsonResponse
    {
        return $this->ok([
            'notifications' => $request->user()->unreadNotifications()->count(),
            'invitations' => Invitation::query()->open()->where('awaiting_user_id', $request->user()->id)->count(),
            'meetups' => Meetup::query()->awaitingAnswerOf($request->user())->count(),
            'invites' => ['left' => $invitations->leftToday($request->user()), 'per_day' => config('chiya.invitations.per_day')],
        ]);
    }
}
