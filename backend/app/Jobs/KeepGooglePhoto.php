<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\PhotoService;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Saves our own copy of somebody's Google picture, after the photo check has seen it.
 * Runs right after the sign-in was answered. If it fails, the next sign-in tries again.
 */
class KeepGooglePhoto
{
    use Dispatchable;

    private const MAX_BYTES = 5 * 1024 * 1024;

    public function __construct(private readonly User $user) {}

    public function handle(PhotoService $photos): void
    {
        try {
            $data = $this->download();
            if (strlen($data) <= self::MAX_BYTES && @getimagesizefromstring($data) !== false) {
                $photos->keepGooglePhoto($this->user, $data);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function download(): string
    {
        // Google adds the size at the end of the link, e.g. "=s96-c".
        $link = preg_replace('/=s\d+(-c)?$/', '', $this->user->avatar_url).'=s720-c';
        $answer = Http::withoutRedirecting()->connectTimeout(3)->timeout(10)->withOptions(['stream' => true])->get($link)->throw();

        return Utils::copyToString($answer->toPsrResponse()->getBody(), self::MAX_BYTES + 1);
    }
}
