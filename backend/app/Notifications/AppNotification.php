<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Every message the app can show. Only the type and names are stored; the text
 * is written when it is read, in the reader's language.
 */
class AppNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public const TEXTS = [
        'invitation_received' => ['New Chiya invitation', ':name invited you for Chiya.'],
        'invitation_accepted' => ['Chiya confirmed', ':name accepted. See you there!'],
        'invitation_declined' => ['Invitation declined', ':name can\'t make it this time.'],
        'invitation_new_time' => ['New time suggested', ':name suggested another time.'],
        'meetup_reminder' => ['Chiya tomorrow', 'You are meeting :name at :place.'],
        'meetup_reminder_soon' => ['Chiya in a little while', 'Meeting :name at :place. Let a friend know where you are.'],
        'meetup_cancelled' => ['Meetup cancelled', ':name cancelled the meetup.'],
        'verified' => ['You are verified', 'Your photo is approved. People can see you now.'],
        'photo_approved' => ['Photo approved', 'Your new photo is now visible.'],
        'photo_rejected' => ['Photo not approved', 'Please add a clear photo of yourself and scan your face again.'],
        'account_reactivated' => ['Welcome back', 'Your account is active again.'],
    ];

    /** @param array<string, string> $params */
    public function __construct(
        public readonly string $key,
        public readonly array $params = [],
        public readonly ?string $target = null,
        public readonly ?int $targetId = null,
    ) {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(User $user): array
    {
        return FcmChannel::isConfigured() ? ['database', FcmChannel::class] : ['database'];
    }

    /** The in-app inbox is instant; only push delivery waits for the queue worker. */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function databaseType(): string
    {
        return $this->key;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['params' => $this->params, 'target' => $this->target, 'target_id' => $this->targetId];
    }

    /**
     * @param  array<string, string>  $params
     * @return array{title: string, body: string}
     */
    public static function text(string $key, array $params, ?string $locale = null): array
    {
        // Announcements carry their own words, in both languages.
        if ($key === 'announcement') {
            $suffix = ($locale ?? app()->getLocale()) === 'ne' && filled($params['body_ne'] ?? null) ? '_ne' : '';

            return ['title' => $params["title{$suffix}"] ?? $params['title'], 'body' => $params["body{$suffix}"]];
        }

        [$title, $body] = self::TEXTS[$key];

        return ['title' => __($title, $params, $locale), 'body' => __($body, $params, $locale)];
    }
}
