<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Asks the photo check service (the photo-check folder). When it cannot answer,
 * nothing is approved by itself: an admin decides.
 */
class PhotoScanner
{
    public function isSetUp(): bool
    {
        return filled(config('chiya.photo_check.url')) && filled(config('chiya.photo_check.key'));
    }

    /** Can this picture be a profile photo? */
    public function photo(string $jpeg, User $user, string $source = 'profile'): PhotoCheck
    {
        return $this->check('scan', ['photo' => $jpeg], ['source' => $source, 'ref' => $user->public_id]);
    }

    /** Is the live person, first looking straight and then turned, the one on the photo? */
    public function faces(string $photo, string $selfie, string $turned, User $user): PhotoCheck
    {
        return $this->check('faces', ['photo' => $photo, 'selfie' => $selfie, 'turned' => $turned], ['ref' => $user->public_id]);
    }

    /** Is the same person on both photos? */
    public function samePerson(string $photo, string $known, User $user): bool
    {
        return $this->send('same', ['photo' => $photo, 'known_photo' => $known], ['ref' => $user->public_id])?->json('same') === true;
    }

    /** @return array<string, mixed>|null numbers for the admin panel, null when the service does not answer */
    public function status(int $days): ?array
    {
        return $this->read('status', ['days' => $days]);
    }

    /** @return array<int, array<string, mixed>> the latest lines of its log file */
    public function log(int $limit): array
    {
        return $this->read('logs', ['limit' => $limit])['lines'] ?? [];
    }

    /**
     * @param  array<string, string>  $pictures
     * @param  array<string, string>  $details
     */
    private function check(string $path, array $pictures, array $details): PhotoCheck
    {
        $answer = $this->send($path, $pictures, $details)?->json();

        return isset($answer['verdict']) ? PhotoCheck::from($answer) : PhotoCheck::missing();
    }

    /**
     * @param  array<string, string>  $pictures
     * @param  array<string, string>  $details
     */
    private function send(string $path, array $pictures, array $details): ?Response
    {
        return $this->ask(function (PendingRequest $http) use ($path, $pictures, $details) {
            foreach ($pictures as $name => $jpeg) {
                $http->attach($name, $jpeg, "$name.jpg");
            }

            return $http->post($path, $details);
        });
    }

    /**
     * @param  array<string, int>  $query
     * @return array<string, mixed>|null
     */
    private function read(string $path, array $query): ?array
    {
        return $this->ask(fn (PendingRequest $http) => $http->timeout(3)->get($path, $query))?->json();
    }

    private function ask(callable $request): ?Response
    {
        if (! $this->isSetUp()) {
            return null;
        }
        $http = Http::baseUrl(rtrim(config('chiya.photo_check.url'), '/').'/v1')
            ->withHeader('X-Api-Key', config('chiya.photo_check.key'))
            ->acceptJson()->withoutRedirecting()->connectTimeout(2)->timeout(15);
        try {
            return $request($http)->throw();
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
