<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\ActivityLogger;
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
        $failed = $response->getStatusCode() >= 400 && $response instanceof JsonResponse;

        $this->activity->write($action, $label, $request->attributes->get('actor') ?? $request->user(), array_filter([
            'about' => $about instanceof User ? $about->name.' ('.$about->public_id.')' : null,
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
