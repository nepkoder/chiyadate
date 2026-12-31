<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Jobs\KeepGooglePhoto;
use App\Models\User;

/**
 * Registers or signs in a person from the Google details the app sends.
 * The email identifies the account.
 *
 * These details are trusted as received. To check them against Google first,
 * add that check at the top of handle(): nothing else needs to change.
 */
class GoogleSignInService
{
    public function __construct(private readonly AppTracker $tracker, private readonly PhotoService $photos) {}

    /**
     * @param  array{email: string, name: string, google_id?: ?string, photo_url?: ?string}  $google
     * @return array{user: User, token: string, is_new: bool}
     */
    public function handle(array $google, string $locale, string $device): array
    {
        $user = User::query()->firstOrCreate(
            ['email' => mb_strtolower(trim($google['email']))],
            ['name' => $google['name'], 'locale' => $locale, 'terms_accepted_at' => now()], // the sign-in page says so
        );

        if (! $user->isActive()) {
            throw new ApiException(__('Your account is paused. Please contact support.'), 403, 'account_suspended');
        }

        $picture = $this->googleImage($google['photo_url'] ?? null) ?? $user->avatar_url;
        if ($picture !== $user->avatar_url) {
            $this->photos->forgetGooglePhoto($user); // they changed it at Google
        }

        // The name is only taken from Google once; people can edit it afterwards.
        $user->fill([
            'google_id' => $google['google_id'] ?? $user->google_id,
            'avatar_url' => $picture,
            'locale' => $locale,
            'last_active_at' => now(),
        ])->save();
        $this->tracker->visit($user);
        if ($picture !== null && $user->google_photo_path === null) {
            KeepGooglePhoto::dispatchAfterResponse($user);
        }

        return [
            'user' => $user,
            'token' => $user->createToken($device)->plainTextToken,
            'is_new' => $user->wasRecentlyCreated,
        ];
    }

    /** Only keep links that point to Google's own image host. */
    private function googleImage(?string $url): ?string
    {
        $parts = $url ? parse_url($url) : null;

        return ($parts['scheme'] ?? null) === 'https' && str_ends_with($parts['host'] ?? '', '.googleusercontent.com') ? $url : null;
    }
}
