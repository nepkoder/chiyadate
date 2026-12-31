<?php

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Enums\MeetupStatus;
use App\Enums\ReportStatus;
use App\Models\Block;
use App\Models\Invitation;
use App\Models\Meetup;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SafetyService
{
    public function __construct(private readonly MeetupService $meetups) {}

    /** Blocking also closes anything still open between the two people. */
    public function block(User $user, User $other): void
    {
        DB::transaction(function () use ($user, $other) {
            User::lockTogether([$user->id, $other->id]); // an answer sent at this moment comes before or after, not in between
            Block::query()->firstOrCreate(['blocker_id' => $user->id, 'blocked_id' => $other->id]);

            Invitation::query()->between($user->id, $other->id)
                ->where('status', InvitationStatus::Pending)
                ->update(['status' => InvitationStatus::Withdrawn, 'awaiting_user_id' => null, 'responded_at' => now()]);
        }, 3);

        Meetup::query()
            ->where('status', MeetupStatus::Upcoming)
            ->whereHas('participants', fn ($q) => $q->whereKey($user->id))
            ->whereHas('participants', fn ($q) => $q->whereKey($other->id))
            ->get()
            ->each(fn (Meetup $meetup) => $this->meetups->cancel($meetup, $user));
    }

    public function unblock(User $user, User $other): void
    {
        Block::query()->where('blocker_id', $user->id)->where('blocked_id', $other->id)->delete();
    }

    /** @param array{reason: string, details?: ?string, meetup_id?: ?int} $data */
    public function report(User $user, User $other, array $data): Report
    {
        // Reporting twice updates the open report instead of filling the queue.
        return Report::query()->updateOrCreate(
            ['reporter_id' => $user->id, 'reported_id' => $other->id, 'status' => ReportStatus::Open],
            $data,
        );
    }
}
