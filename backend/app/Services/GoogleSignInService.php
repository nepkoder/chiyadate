<?php

namespace App\Services;

use App\Exceptions\ApiException;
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
    public function __construct(private readonly AppTracker $tracker) {}

    /**
     * @param  array{email: string, name: string, google_id?: ?string}  $google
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

        // The name is only taken from Google once; people can edit it afterwards.
        $user->fill([
            'google_id' => $google['google_id'] ?? $user->google_id,
            'locale' => $locale,
            'last_active_at' => now(),
        ])->save();
        $this->tracker->visit($user);

        return [
            'user' => $user,
            'token' => $user->createToken($device)->plainTextToken,
            'is_new' => $user->wasRecentlyCreated,
        ];
    }
}
