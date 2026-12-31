<?php

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Enums\MeetupStatus;
use App\Exceptions\ApiException;
use App\Models\Invitation;
use App\Models\Meetup;
use App\Models\User;
use App\Models\Venue;
use App\Notifications\AppNotification;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class InvitationService
{
    public function __construct(private readonly DiscoveryService $discovery) {}

    /** @param array{purpose: string, starts_at: string, venue_id: int, message?: ?string} $data */
    public function send(User $sender, User $recipient, array $data): Invitation
    {
        $venue = Venue::query()->findOrFail($data['venue_id']);
        $startsAt = CarbonImmutable::parse($data['starts_at'])->utc();
        $this->assertOpen($venue, $startsAt);

        $invitation = DB::transaction(function () use ($sender, $recipient, $data, $venue, $startsAt) {
            // Lock both people, always in the same order, so two quick taps (or two
            // people inviting each other at once) cannot create two invitations.
            User::query()->whereKey([$sender->id, $recipient->id])->orderBy('id')->lockForUpdate()->get();
            $this->assertCanInvite($sender, $recipient, $data['purpose']);
            $this->assertFree($sender, $startsAt);

            $invitation = Invitation::query()->create([
                'sender_id' => $sender->id,
                'recipient_id' => $recipient->id,
                'awaiting_user_id' => $recipient->id,
                'purpose' => $data['purpose'],
                'status' => InvitationStatus::Pending,
                'starts_at' => $startsAt,
                'venue_id' => $venue->id,
                'venue_name' => $venue->name,
                'message' => $data['message'] ?? null,
                'expires_at' => $this->expiry($startsAt),
            ]);
            $invitation->proposals()->create(['proposed_by' => $sender->id, 'starts_at' => $startsAt]);

            return $invitation;
        });

        $recipient->notify(new AppNotification('invitation_received', $invitation->notice($sender), 'invitation', $invitation->id));

        return $invitation;
    }

    public function accept(Invitation $invitation, User $user): Meetup
    {
        $meetup = $this->answer($invitation, $user, function (Invitation $locked) use ($user) {
            // Both are locked, so two answers at once cannot put one person in two places.
            User::query()->whereKey([$locked->sender_id, $locked->recipient_id])->orderBy('id')->lockForUpdate()->get();
            $this->assertFree($user, $locked->starts_at);
            $this->assertFree($locked->otherPerson($user), $locked->starts_at, theirs: true);
            $locked->update(['status' => InvitationStatus::Accepted, 'awaiting_user_id' => null, 'responded_at' => now()]);

            $meetup = Meetup::query()->create([
                'invitation_id' => $locked->id,
                'purpose' => $locked->purpose,
                'starts_at' => $locked->starts_at,
                'venue_id' => $locked->venue_id,
                'venue_name' => $locked->venue_name,
            ]);
            $meetup->participants()->attach([$locked->sender_id, $locked->recipient_id]);

            return $meetup;
        });

        $invitation->otherPerson($user)
            ->notify(new AppNotification('invitation_accepted', $meetup->notice($user), 'meetup', $meetup->id));

        return $meetup;
    }

    public function decline(Invitation $invitation, User $user): void
    {
        $this->answer($invitation, $user, fn (Invitation $locked) => $locked->update([
            'status' => InvitationStatus::Declined, 'awaiting_user_id' => null, 'responded_at' => now(),
        ]));

        $invitation->otherPerson($user)
            ->notify(new AppNotification('invitation_declined', ['name' => $user->name], 'invitation', $invitation->id));
    }

    public function suggestTime(Invitation $invitation, User $user, string $startsAt): void
    {
        $startsAt = CarbonImmutable::parse($startsAt)->utc();

        $this->answer($invitation, $user, function (Invitation $locked) use ($user, $startsAt) {
            if ($locked->proposals()->count() > config('chiya.invitations.max_time_changes')) {
                throw new ApiException(__('This invitation has changed many times. Please accept or decline it.'), 422, 'too_many_changes');
            }
            if ($locked->venue) {
                $this->assertOpen($locked->venue, $startsAt);
            }
            $this->assertFree($user, $startsAt);
            $locked->proposals()->create(['proposed_by' => $user->id, 'starts_at' => $startsAt]);
            $locked->update([
                'starts_at' => $startsAt,
                'awaiting_user_id' => $locked->sender_id === $user->id ? $locked->recipient_id : $locked->sender_id,
                'expires_at' => $this->expiry($startsAt),
            ]);
        });

        $invitation->otherPerson($user)
            ->notify(new AppNotification('invitation_new_time', $invitation->refresh()->notice($user), 'invitation', $invitation->id));
    }

    public function withdraw(Invitation $invitation, User $user): void
    {
        DB::transaction(function () use ($invitation, $user) {
            $locked = $this->lockOpen($invitation);
            if ($locked->sender_id !== $user->id) {
                throw new ApiException(__('Only the sender can withdraw an invitation.'), 403);
            }
            $locked->update(['status' => InvitationStatus::Withdrawn, 'awaiting_user_id' => null, 'responded_at' => now()]);
        });
    }

    public function expireOverdue(): int
    {
        return Invitation::query()
            ->where('status', InvitationStatus::Pending)
            ->where('expires_at', '<=', now())
            ->update(['status' => InvitationStatus::Expired, 'awaiting_user_id' => null]);
    }

    /**
     * @template T
     *
     * @param  callable(Invitation): T  $change
     * @return T
     */
    private function answer(Invitation $invitation, User $user, callable $change): mixed
    {
        return DB::transaction(function () use ($invitation, $user, $change) {
            $locked = $this->lockOpen($invitation);
            if ($locked->awaiting_user_id !== $user->id) {
                throw new ApiException(__('You are waiting for their answer.'), 409, 'not_your_turn');
            }
            if ($user->hasBlockWith($locked->otherPerson($user))) {
                throw new ApiException(__('This person is not available.'), 422, 'unavailable');
            }

            return $change($locked);
        });
    }

    private function lockOpen(Invitation $invitation): Invitation
    {
        $locked = Invitation::query()->lockForUpdate()->findOrFail($invitation->id);
        if (! $locked->isOpen()) {
            throw new ApiException(__('This invitation is already closed.'), 409, 'closed');
        }

        return $locked;
    }

    private function assertCanInvite(User $sender, User $recipient, string $purpose): void
    {
        $limits = config('chiya.invitations');

        if (! $recipient->profile?->allow_invitations || ! $this->discovery->canMeet($sender, $recipient)) {
            throw new ApiException(__('This person is not available for invitations right now.'), 422, 'unavailable');
        }
        if (! $recipient->purposes()->map->value->contains($purpose)) {
            throw new ApiException(__('They are not looking for this kind of Chiya.'), 422, 'purpose_mismatch');
        }
        if (Invitation::query()->open()->between($sender->id, $recipient->id)->exists()) {
            throw new ApiException(__('You already have an open invitation with this person.'), 409, 'already_open');
        }

        if (Invitation::query()->recentlyDeclined($sender->id)->where('recipient_id', $recipient->id)->exists()) {
            throw new ApiException(__('They recently declined. Please give it a few days.'), 422, 'declined_recently');
        }

        $sentToday = Invitation::query()
            ->where('sender_id', $sender->id)->where('created_at', '>', now()->subDay())->count();
        if ($sentToday >= $limits['per_day']) {
            throw new ApiException(__('You have reached today\'s invitation limit. Try again tomorrow.'), 429, 'daily_limit');
        }
    }

    private function assertOpen(Venue $venue, CarbonInterface $startsAt): void
    {
        if (! $venue->isOpenAt($startsAt)) {
            throw new ApiException(__('This Chiya Spot is closed at that time.'), 422, 'spot_closed');
        }
    }

    private function assertFree(User $person, CarbonInterface $startsAt, bool $theirs = false): void
    {
        $gap = config('chiya.invitations.gap_minutes');
        $busy = $person->meetups()->where('status', MeetupStatus::Upcoming)
            ->where('starts_at', '>', $startsAt->copy()->subMinutes($gap))
            ->where('starts_at', '<', $startsAt->copy()->addMinutes($gap))
            ->exists();
        if ($busy) {
            throw new ApiException($theirs
                ? __('They are no longer free at this time. Please suggest another time.')
                : __('You already have a meetup around this time.'), 409, $theirs ? 'they_are_busy' : 'you_are_busy');
        }
    }

    private function expiry(CarbonImmutable $startsAt): CarbonImmutable
    {
        return $startsAt->min(CarbonImmutable::now()->addDays(config('chiya.invitations.expire_after_days')));
    }
}
