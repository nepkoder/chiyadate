<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\AppNotification;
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
        'everyone' => 'Everyone',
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
        self::audience($this->audience, $this->email)->chunkById(200, function ($users) {
            foreach ($users as $user) {
                try {
                    $user->notify(new AppNotification('announcement', array_filter($this->message)));
                } catch (Throwable $e) {
                    report($e); // one bad row must not stop the rest
                }
            }
        });
    }

    public static function audience(string $audience, ?string $email = null): Builder
    {
        $users = User::query()->where('status', 'active');

        return match ($audience) {
            'everyone' => $users,
            'incomplete' => $users->whereDoesntHave('profile', fn ($q) => $q->whereNotNull('completed_at')),
            'no_photo' => $users->whereDoesntHave('photos', fn ($q) => $q->where('status', 'approved')),
            'inactive' => $users->where(fn ($q) => $q->whereNull('last_active_at')->orWhere('last_active_at', '<', now()->subDays(14))),
            'person' => $users->where('email', mb_strtolower(trim((string) $email))),
        };
    }
}
