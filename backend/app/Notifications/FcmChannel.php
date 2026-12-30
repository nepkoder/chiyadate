<?php

namespace App\Notifications;

use App\Models\DeviceToken;
use App\Models\User;
use Composer\CaBundle\CaBundle;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Sends push messages through Firebase Cloud Messaging (HTTP v1). */
class FcmChannel
{
    public static function isConfigured(): bool
    {
        $firebase = config('chiya.firebase');

        return filled($firebase['project_id']) && filled($firebase['credentials']) && is_file($firebase['credentials']);
    }

    public function send(User $user, AppNotification $notification): void
    {
        $text = AppNotification::text($notification->key, $notification->params, $user->locale);
        $url = 'https://fcm.googleapis.com/v1/projects/'.config('chiya.firebase.project_id').'/messages:send';

        foreach ($user->deviceTokens as $device) {
            $response = Http::withToken($this->accessToken())->withOptions(['verify' => CaBundle::getSystemCaRootBundlePath()])->timeout(10)->post($url, ['message' => [
                'token' => $device->token,
                'notification' => $text,
                'data' => array_filter([
                    'type' => $notification->key,
                    'target' => $notification->target,
                    'target_id' => $notification->targetId ? (string) $notification->targetId : null,
                ]),
                'android' => ['priority' => 'high'],
            ]]);

            if ($response->status() === 404) {
                DeviceToken::query()->whereKey($device->id)->delete(); // app was uninstalled
            } elseif ($response->failed()) {
                Log::warning('Push notification failed', ['user' => $user->public_id, 'status' => $response->status()]);
            }
        }
    }

    private function accessToken(): string
    {
        return Cache::remember('fcm.token', now()->addMinutes(50), fn () => (new ServiceAccountCredentials(
            'https://www.googleapis.com/auth/firebase.messaging',
            config('chiya.firebase.credentials'),
        ))->fetchAuthToken(HttpHandlerFactory::build(
            // Many Windows PHP installs have no certificate list of their own.
            new Client(['verify' => CaBundle::getSystemCaRootBundlePath(), 'timeout' => 10])
        ))['access_token']);
    }
}
