<?php

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Enums\MeetupStatus;
use App\Enums\UserStatus;
use App\Enums\Verification;
use App\Models\Invitation;
use App\Models\Meetup;
use App\Models\SupportMessage;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Support\Facades\DB;

class AccountService
{
    public function __construct(private readonly MeetupService $meetups, private readonly PhotoService $photos) {}

    public function suspend(User $user, string $reason): void
    {
        $user->update(['status' => UserStatus::Suspended, 'suspended_reason' => $reason]);
        $user->tokens()->delete();
        $this->closeEverythingOpen($user);
    }

    public function reactivate(User $user): void
    {
        $user->update(['status' => UserStatus::Active, 'suspended_reason' => null]);
        $user->notify(new AppNotification('account_reactivated'));
    }

    /**
     * Removes everything personal. A nameless row stays behind so the other
     * person's meetup history and any safety reports still make sense.
     */
    public function delete(User $user): void
    {
        $this->closeEverythingOpen($user);
        $this->photos->remove($user->photos()->get());
        $this->photos->forgetGooglePhoto($user);

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->deviceTokens()->delete();
            $user->notifications()->delete();
            DB::table('app_events')->where('user_id', $user->id)->delete();
            SupportMessage::query()->where('user_id', $user->id)->delete();
            $user->purposeRows()->delete();
            $user->interests()->detach();
            $user->teasToTry()->detach();
            $user->profile()->delete();
            Invitation::query()->where('sender_id', $user->id)->update(['message' => null]);

            $user->forceFill([
                'name' => 'Deleted user',
                'email' => "deleted-{$user->public_id}@deleted.invalid",
                'google_id' => null,
                'avatar_url' => null,
                'status' => UserStatus::Deleted,
                'verification' => Verification::None,
            ])->save();
            $user->delete();
        });
    }

    private function closeEverythingOpen(User $user): void
    {
        Invitation::query()
            ->where('status', InvitationStatus::Pending)
            ->where(fn ($q) => $q->where('sender_id', $user->id)->orWhere('recipient_id', $user->id))
            ->update(['status' => InvitationStatus::Withdrawn, 'awaiting_user_id' => null, 'responded_at' => now()]);

        Meetup::query()
            ->where('status', MeetupStatus::Upcoming)
            ->whereHas('participants', fn ($q) => $q->whereKey($user->id))
            ->get()
            ->each(fn (Meetup $meetup) => $this->meetups->cancel($meetup, $user));
    }
}
