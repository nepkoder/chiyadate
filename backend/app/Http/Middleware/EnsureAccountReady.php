<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Services\AppTracker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountReady
{
    public function __construct(private readonly AppTracker $tracker) {}

    public function handle(Request $request, Closure $next, string $needs = 'account'): Response
    {
        $user = $request->user();

        if (! $user->isActive()) {
            throw new ApiException(__('Your account is paused. Please contact support.'), 403, 'account_suspended');
        }
        if ($needs !== 'account' && ! $user->hasCompletedProfile()) {
            throw new ApiException(__('Please finish your profile first.'), 403, 'profile_incomplete');
        }
        if ($needs === 'verified' && ! $user->isVerified()) {
            throw new ApiException(__('Please verify your photo first.'), 403, 'not_verified');
        }
        $seen = $user->last_active_at;
        if ($seen === null || $seen->lt(now()->subMinutes(5)) || ! $seen->isSameHour(now())) {
            $user->newQuery()->whereKey($user->id)->toBase()->update(['last_active_at' => now()]);
            $this->tracker->visit($user);
        }

        return $next($request);
    }
}
