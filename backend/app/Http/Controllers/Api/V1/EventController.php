<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\AppTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventController extends ApiController
{
    /** The app sends its screens and actions in small groups. */
    public function store(Request $request, AppTracker $tracker): JsonResponse
    {
        $data = $request->validate([
            'session' => ['required', 'string', 'max:36', 'alpha_dash'],
            'events' => ['required', 'array', 'min:1', 'max:50'],
            'events.*.name' => ['required', Rule::in(array_keys(config('tracking.events')))],
            'events.*.screen' => ['nullable', 'required_if:events.*.name,screen', Rule::in(array_keys(config('tracking.screens')))],
            'events.*.detail' => ['nullable', 'string', 'max:80'],
            'events.*.at' => ['required', 'date'],
        ]);
        $actor = $request->user('sanctum') ?? AppTracker::guest($request);
        abort_if($actor === null, 422);
        $tracker->events($actor, $data['session'], $data['events'], [
            'platform' => mb_substr((string) $request->header('X-Platform'), 0, 20),
            'app' => mb_substr((string) $request->header('X-App-Version'), 0, 20),
            'ip' => $request->ip(),
        ]);

        return $this->ok(['saved' => count($data['events'])]);
    }
}
