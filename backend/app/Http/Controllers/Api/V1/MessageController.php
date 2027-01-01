<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\SupportMessage;
use App\Services\AppTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Contact us: questions for the team. Open to everyone, with or without an account. */
class MessageController extends ApiController
{
    public function store(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        abort_if($request->bearerToken() && ! $user, 401, __('Please sign in again.'));

        $data = $request->validate([
            // Version 1.0.0 of the app could also send feedback, which is gone.
            'kind' => ['sometimes', Rule::in(['contact'])],
            'topic' => ['required', Rule::in(array_keys(SupportMessage::TOPICS))],
            'message' => ['required', 'string', 'max:2000'],
            // We know a member already. A guest who asks something has to say where the answer goes.
            'name' => [! $user ? 'required' : 'nullable', 'string', 'max:80'],
            'email' => [! $user ? 'required' : 'nullable', 'email', 'max:255'],
        ], ['kind.in' => __('Please use Contact us to write to us.')]);
        unset($data['kind']);

        $message = SupportMessage::create([
            ...$data,
            ...($user ? ['user_id' => $user->id, 'name' => null, 'email' => null] : ['guest' => AppTracker::guest($request)]),
            'platform' => mb_substr((string) $request->header('X-Platform'), 0, 20) ?: null,
            'app_version' => mb_substr((string) $request->header('X-App-Version'), 0, 20) ?: null,
        ]);
        $request->attributes->set('about', 'Question: '.$message->topicLabel());

        return $this->ok(status: 201);
    }
}
