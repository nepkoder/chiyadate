<?php

namespace App\Services;

use App\Enums\MeetupStatus;
use App\Exceptions\ApiException;
use App\Models\Meetup;
use App\Models\User;
use App\Models\Venue;
use App\Notifications\AppNotification;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class MeetupService
{
    public function cancel(Meetup $meetup, User $user, ?string $reason = null): void
    {
        $people = $meetup->participants()->pluck('users.id');
        DB::transaction(function () use ($meetup, $user, $reason, $people) {
            User::lockTogether($people);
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
        }, 3);

        $meetup->participants()->whereKeyNot($user->id)->get()->each(
            fn (User $other) => $other->notify(new AppNotification('meetup_cancelled', $meetup->notice($user), 'meetup', $meetup->id))
        );
    }

    /** Asks the other person for a new time. Nothing changes until they agree. */
    public function suggestTime(Meetup $meetup, User $user, string $startsAt): void
    {
        $startsAt = CarbonImmutable::parse($startsAt)->utc();

        $this->move($meetup, function (Meetup $locked) use ($user, $startsAt) {
            if ($startsAt->equalTo($locked->starts_at)) {
                throw new ApiException(__('This is already the time of your Chiya.'), 422, 'same_time');
            }
            if ($locked->time_changes >= config('chiya.meetups.max_time_changes')) {
                throw new ApiException(__('The time has been changed many times. Please keep it or cancel the meetup.'), 422, 'too_many_changes');
            }
            if ($locked->venue) {
                $this->assertOpen($locked->venue, $startsAt);
            }
            $this->assertFree($user, $startsAt, except: $locked);
            $locked->update(['new_starts_at' => $startsAt, 'new_time_by' => $user->id, 'time_changes' => $locked->time_changes + 1]);
        });

        $this->tellOthers($meetup, $user, 'meetup_new_time', $startsAt);
    }

    /** They agree to the time they saw: it may have been replaced by another one meanwhile. */
    public function agreeToTime(Meetup $meetup, User $user, string $startsAt): void
    {
        $startsAt = CarbonImmutable::parse($startsAt)->utc();

        $this->move($meetup, function (Meetup $locked) use ($user, $startsAt) {
            if (! $locked->hasNewTime() || ! $startsAt->equalTo($locked->new_starts_at)) {
                throw new ApiException(__('This suggestion is no longer open.'), 409, 'closed');
            }
            if ($locked->new_time_by === $user->id) {
                throw new ApiException(__('You are waiting for their answer.'), 409, 'not_your_turn');
            }
            foreach ($locked->participants as $person) {
                $this->assertFree($person, $startsAt, theirs: ! $person->is($user), except: $locked);
            }
            $locked->update([
                'starts_at' => $startsAt, 'new_starts_at' => null, 'new_time_by' => null,
                'day_reminder_at' => null, 'hour_reminder_at' => null,
            ]);
        });

        $this->tellOthers($meetup, $user, 'meetup_time_agreed', $startsAt);
    }

    /** Keeps the agreed time: the other person says no, or somebody takes their own suggestion back. */
    public function keepTime(Meetup $meetup, User $user): void
    {
        $wasTheirs = $this->move($meetup, function (Meetup $locked) use ($user) {
            if (! $locked->hasNewTime()) {
                throw new ApiException(__('This suggestion is no longer open.'), 409, 'closed');
            }
            $theirs = $locked->new_time_by !== $user->id;
            $locked->update(['new_starts_at' => null, 'new_time_by' => null]);

            return $theirs;
        });

        if ($wasTheirs) {
            $this->tellOthers($meetup, $user, 'meetup_time_kept', $meetup->starts_at);
        }
    }

    /**
     * @template T
     *
     * @param  callable(Meetup): T  $change
     * @return T
     */
    private function move(Meetup $meetup, callable $change): mixed
    {
        $people = $meetup->participants()->pluck('users.id');

        return DB::transaction(function () use ($meetup, $change, $people) {
            User::lockTogether($people); // two answers at once must not put one person in two places
            $locked = Meetup::query()->lockForUpdate()->findOrFail($meetup->id);
            if (! $locked->canMove()) {
                throw new ApiException(__('The time of this meetup can no longer be changed.'), 409, 'closed');
            }

            return $change($locked);
        }, 3);
    }

    private function tellOthers(Meetup $meetup, User $user, string $key, CarbonInterface $at): void
    {
        $about = ['at' => $at->toIso8601ZuluString()] + $meetup->notice($user);
        $meetup->participants()->whereKeyNot($user->id)->get()->each(
            fn (User $other) => $other->notify(new AppNotification($key, $about, 'meetup', $meetup->id))
        );
    }

    public function assertOpen(Venue $venue, CarbonInterface $startsAt): void
    {
        if (! $venue->isOpenAt($startsAt)) {
            throw new ApiException(__('This Chiya Spot is closed at that time.'), 422, 'spot_closed');
        }
    }

    public function assertFree(User $person, CarbonInterface $startsAt, bool $theirs = false, ?Meetup $except = null): void
    {
        $gap = config('chiya.invitations.gap_minutes');
        $busy = $person->meetups()->where('status', MeetupStatus::Upcoming)
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->where('starts_at', '>', $startsAt->copy()->subMinutes($gap))
            ->where('starts_at', '<', $startsAt->copy()->addMinutes($gap))
            ->exists();
        if ($busy) {
            throw new ApiException($theirs
                ? __('They are no longer free at this time. Please suggest another time.')
                : __('You already have a meetup around this time.'), 409, $theirs ? 'they_are_busy' : 'you_are_busy');
        }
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
                        $person->notify(new AppNotification($type, $meetup->notice($other), 'meetup', $meetup->id));
                        $sent++;
                    }
                }
            });

        return $sent;
    }
}
