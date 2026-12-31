<?php

namespace App\Notifications;

use App\Models\User;
use Carbon\CarbonImmutable;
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

    /** Title, text, and the text used when time and place are known. */
    public const TEXTS = [
        'invitation_received' => ['New Chiya invitation', ':name invited you for Chiya.', ':name invited you for Chiya: :when, :place.'],
        'invitation_accepted' => ['Chiya confirmed', ':name accepted. See you there!', ':name accepted: :when, :place. See you there!'],
        'invitation_declined' => ['Invitation declined', ':name can\'t make it this time.'],
        'invitation_new_time' => ['New time suggested', ':name suggested another time.', ':name suggested a new time: :when, :place.'],
        'meetup_new_time' => ['New time suggested', ':name would like to change the time of your Chiya.', ':name would like to meet at another time: :when. Do you agree?'],
        'meetup_time_agreed' => ['New time agreed', ':name agreed to the new time.', ':name agreed: :when, :place. See you there!'],
        'meetup_time_kept' => ['The time stays the same', ':name can\'t make the new time.', ':name can\'t make the new time. It stays: :when, :place.'],
        'meetup_reminder' => ['Your Chiya is coming up', 'You are meeting :name at :place.', 'You are meeting :name: :when, :place.'],
        'meetup_reminder_soon' => ['Chiya in a little while', 'Meeting :name at :place. Let a friend know where you are.', 'Meeting :name: :when, :place. Let a friend know where you are.'],
        'meetup_cancelled' => ['Meetup cancelled', ':name cancelled the meetup.', ':name cancelled the meetup: :when, :place.'],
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

    /** The in-app list is written at once. Push only makes its jobs here; the queue worker sends them. */
    public function viaConnections(): array
    {
        return ['database' => 'sync', FcmChannel::class => 'sync'];
    }

    /** Seconds a phone that is switched off may still get this later. */
    public function usefulFor(): int
    {
        return $this->key === 'meetup_reminder_soon' ? 7200 : 86400;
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
        if (isset($params['at'], $params['place'])) {
            $body = self::TEXTS[$key][2] ?? $body;
            $params['when'] = self::when($params['at'], $locale ?? app()->getLocale());
        }

        return ['title' => __($title, $params, $locale), 'body' => __($body, $params, $locale)];
    }

    /** Nepal time, the way the app writes it. */
    private static function when(string $at, string $locale): string
    {
        $text = CarbonImmutable::parse($at)->timezone(config('chiya.timezone'))->locale($locale)->translatedFormat('D, j M, g:i A');

        return $locale === 'ne' ? strtr($text, array_combine(range(0, 9), mb_str_split('०१२३४५६७८९'))) : $text;
    }
}
