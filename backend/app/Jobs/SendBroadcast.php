<?php

namespace App\Jobs;

use App\Models\DeviceToken;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Notifications\FcmChannel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Sends one admin message to a group of people, in small batches. */
class SendBroadcast implements ShouldQueue
{
    use Queueable;

    public int $tries = 1; // never message people twice

    public int $timeout = 900;

    public const AUDIENCES = [
        'all' => 'Everyone, members and guests',
        'everyone' => 'All members',
        'guests' => 'Guests, not signed in',
        'incomplete' => 'Signed up, profile not finished',
        'no_photo' => 'No approved photo yet',
        'inactive' => 'Not seen for 14 days',
        'person' => 'One person',
    ];

    /** @param array{title: string, body: string, title_ne?: ?string, body_ne?: ?string} $message */
    public function __construct(
        public readonly array $message,
        public readonly string $audience,
        public readonly ?string $email = null,
    ) {}

    public function handle(): void
    {
        $message = new AppNotification('announcement', array_filter($this->message), 'notifications');

        self::members($this->audience, $this->email)?->chunkById(200, function ($users) use ($message) {
            foreach ($users as $user) {
                try {
                    $user->notify(clone $message);
                } catch (Throwable $e) {
                    report($e); // one bad row must not stop the rest
                }
            }
        });

        // Guests have no list in the app, so for them it is only a push message.
        self::guests($this->audience)?->chunkById(200, function ($phones) use ($message) {
            foreach ($phones as $phone) {
                SendPush::dispatch($phone->id, null, FcmChannel::message($message, $phone->locale));
            }
        });
    }

    /** People and guest phones that would get it now. */
    public static function count(string $audience, ?string $email = null): int
    {
        return (self::members($audience, $email)?->count() ?? 0) + (self::guests($audience)?->count() ?? 0);
    }

    private static function guests(string $audience): ?Builder
    {
        return in_array($audience, ['all', 'guests'], true) && FcmChannel::isConfigured() ? DeviceToken::query()->ofGuests() : null;
    }

    private static function members(string $audience, ?string $email = null): ?Builder
    {
        $users = User::query()->where('status', 'active');

        return match ($audience) {
            'all', 'everyone' => $users,
            'guests' => null,
            'incomplete' => $users->whereDoesntHave('profile', fn ($q) => $q->whereNotNull('completed_at')),
            'no_photo' => $users->whereDoesntHave('photos', fn ($q) => $q->where('status', 'approved')),
            'inactive' => $users->where(fn ($q) => $q->whereNull('last_active_at')->orWhere('last_active_at', '<', now()->subDays(14))),
            'person' => $users->where('email', mb_strtolower(trim((string) $email))),
        };
    }
}
