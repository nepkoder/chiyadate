<?php

namespace App\Jobs;

use App\Models\DeviceToken;
use Composer\CaBundle\CaBundle;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use GuzzleHttp\Client;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** One push message to one phone, through Firebase Cloud Messaging. Tried again when the network or Firebase has a problem. */
class SendPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    /** Seconds before the second, third and fourth try. */
    private const WAIT = [10, 60, 300];

    /** @param array<string, mixed> $message */
    public function __construct(
        public readonly int $deviceId,
        public readonly ?int $userId, // nobody: a guest
        public readonly array $message,
    ) {
        $this->afterCommit();
    }

    public function handle(): void
    {
        // Signed out meanwhile, or somebody else signed in on this phone: not theirs to read.
        $device = DeviceToken::query()->where('user_id', $this->userId)->find($this->deviceId);
        if (! $device) {
            return;
        }

        try {
            $response = Http::withToken($this->accessToken())
                ->withOptions(['verify' => CaBundle::getSystemCaRootBundlePath()])->timeout(10)
                ->post('https://fcm.googleapis.com/v1/projects/'.config('chiya.firebase.project_id').'/messages:send', [
                    'message' => ['token' => $device->token] + $this->message,
                ]);
        } catch (Throwable $e) {
            $this->again($e->getMessage());

            return;
        }

        match (true) {
            $response->successful() => null,
            $response->status() === 404 => $device->delete(), // the app was uninstalled
            $response->status() === 401 => Cache::forget('fcm.token') && $this->again('401'),
            $response->status() === 429 || $response->serverError() => $this->again((string) $response->status()),
            default => $this->giveUp($response->status().' '.$response->json('error.status')),
        };
    }

    private function again(string $why): void
    {
        $wait = self::WAIT[$this->attempts() - 1] ?? null;
        $wait === null ? $this->giveUp($why) : $this->release($wait);
    }

    private function giveUp(string $why): void
    {
        Log::warning('Push notification failed', ['device' => $this->deviceId, 'type' => $this->message['data']['type'] ?? null, 'why' => $why]);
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
