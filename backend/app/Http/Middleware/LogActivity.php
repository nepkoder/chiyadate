<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\AppTracker;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Writes one line per app action to the daily activity file, after the reply was sent. */
class LogActivity
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('started_at', microtime(true));

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $action = $request->route()?->getName();
        $label = config('activity')[$action] ?? null;
        if ($label === null) {
            return;
        }

        // The "about" name was noted before the action ran, so it survives an account deletion.
        $about = $request->route('person') ?? $request->route('user');
        // Open pages have no sign-in check, so the token, or the guest's phone, says who it is.
        $actor = $request->attributes->get('actor') ?? $request->user()
            ?? ($request->is('api/*') ? $request->user('sanctum') ?? AppTracker::guest($request) : null);
        $failed = $response->getStatusCode() >= 400 && $response instanceof JsonResponse;

        $this->activity->write($action, $label, $actor, array_filter([
            'about' => $about instanceof User ? $about->name.' ('.$about->public_id.')' : $request->attributes->get('about'),
            'record' => $request->route('invitation')?->id ?? $request->route('meetup')?->id,
            'method' => $request->method(),
            'path' => '/'.$request->path(),
            'status' => $response->getStatusCode(),
            'problem' => $failed ? ($response->getData(true)['message'] ?? null) : null,
            'ms' => (int) round((microtime(true) - $request->attributes->get('started_at')) * 1000),
            'ip' => $request->ip(),
            'platform' => mb_substr((string) $request->header('X-Platform'), 0, 20) ?: null,
            'app' => mb_substr((string) $request->header('X-App-Version'), 0, 20) ?: null,
        ], fn ($v) => $v !== null));
    }
}
