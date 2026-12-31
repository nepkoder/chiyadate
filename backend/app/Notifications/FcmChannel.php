<?php

namespace App\Notifications;

use App\Jobs\SendPush;
use App\Models\User;

/** Hands the message to every phone the person is signed in on, one job each, in their own language. */
class FcmChannel
{
    public static function isConfigured(): bool
    {
        $firebase = config('chiya.firebase');

        return filled($firebase['project_id']) && filled($firebase['credentials']) && is_file($firebase['credentials']);
    }

    public function send(User $user, AppNotification $notification): void
    {
        $message = self::message($notification, $user->locale);
        foreach ($user->deviceTokens as $device) {
            SendPush::dispatch($device->id, $user->id, $message);
        }
    }

    /** @return array<string, mixed> in the form Firebase wants, without the phone */
    public static function message(AppNotification $notification, ?string $locale): array
    {
        $about = $notification->targetId ? "{$notification->target}-{$notification->targetId}" : null;

        return [
            'notification' => AppNotification::text($notification->key, $notification->params, $locale),
            'data' => array_filter([
                'type' => $notification->key,
                'target' => $notification->target,
                'target_id' => $notification->targetId ? (string) $notification->targetId : null,
            ]),
            // A newer message about the same invitation takes the place of the older one on the phone.
            'android' => [
                'priority' => 'high',
                'ttl' => $notification->usefulFor().'s',
                'notification' => array_filter(['channel_id' => 'chiya', 'tag' => $about]),
            ],
            'apns' => [
                'headers' => array_filter([
                    'apns-priority' => '10',
                    'apns-expiration' => (string) now()->addSeconds($notification->usefulFor())->timestamp,
                    'apns-collapse-id' => $about,
                ]),
                'payload' => ['aps' => ['sound' => 'default']],
            ],
        ];
    }
}
