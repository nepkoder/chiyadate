<?php

namespace App\Services;

use App\Enums\MeetupStatus;
use App\Exceptions\ApiException;
use App\Models\Meetup;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Support\Facades\DB;

class MeetupService
{
    public function cancel(Meetup $meetup, User $user, ?string $reason = null): void
    {
        DB::transaction(function () use ($meetup, $user, $reason) {
            $locked = Meetup::query()->lockForUpdate()->findOrFail($meetup->id);
            if ($locked->status !== MeetupStatus::Upcoming) {
                throw new ApiException(__('This meetup can no longer be cancelled.'), 409, 'closed');
            }
            $locked->update([
                'status' => MeetupStatus::Cancelled,
                'cancelled_by' => $user->id,
                'cancel_reason' => $reason,
                'cancelled_at' => now(),
            ]);
        });

        $meetup->participants()->whereKeyNot($user->id)->get()->each(
            fn (User $other) => $other->notify(new AppNotification('meetup_cancelled', ['name' => $user->name], 'meetup', $meetup->id))
        );
    }

    /** @param array{rating: int, felt_safe: bool, note?: ?string} $data */
    public function leaveFeedback(Meetup $meetup, User $user, array $data): void
    {
        if ($meetup->status !== MeetupStatus::Completed) {
            throw new ApiException(__('You can leave feedback after the meetup.'), 422, 'not_completed');
        }
        $meetup->feedback()->updateOrCreate(['user_id' => $user->id], $data);
    }

    public function completeFinished(): int
    {
        return Meetup::query()
            ->where('status', MeetupStatus::Upcoming)
            ->where('starts_at', '<=', now()->subHours(config('chiya.meetups.completed_after_hours')))
            ->update(['status' => MeetupStatus::Completed]);
    }

    /** One reminder a day before and one two hours before. */
    public function sendReminders(): int
    {
        return $this->remind('hour_reminder_at', 'meetup_reminder_soon', 2)
            + $this->remind('day_reminder_at', 'meetup_reminder', 24);
    }

    private function remind(string $column, string $type, int $hours): int
    {
        $sent = 0;
        Meetup::query()
            ->where('status', MeetupStatus::Upcoming)
            ->whereNull($column)
            ->whereBetween('starts_at', [now(), now()->addHours($hours)])
            // Within the last two hours only the "soon" reminder makes sense.
            ->when($hours > 2, fn ($q) => $q->where('starts_at', '>', now()->addHours(2)))
            ->with('participants')
            ->chunkById(100, function ($meetups) use ($column, $type, &$sent) {
                foreach ($meetups as $meetup) {
                    $meetup->update([$column => now()]);
                    foreach ($meetup->participants as $person) {
                        $other = $meetup->participants->firstWhere('id', '!=', $person->id);
                        $person->notify(new AppNotification($type, [
                            'name' => $other?->name ?? '', 'place' => $meetup->venue_name,
                        ], 'meetup', $meetup->id));
                        $sent++;
                    }
                }
            });

        return $sent;
    }
}
