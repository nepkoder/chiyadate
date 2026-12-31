<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MessageKind;
use App\Models\SupportMessage;
use App\Services\AppTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Feedback and questions for the team. Open to everyone, with or without an account. */
class MessageController extends ApiController
{
    public function store(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        abort_if($request->bearerToken() && ! $user, 401, __('Please sign in again.'));

        $kind = MessageKind::tryFrom(is_string($request->input('kind')) ? $request->input('kind') : '');
        $isQuestion = $kind === MessageKind::Contact;
        $data = $request->validate([
            'kind' => ['required', Rule::enum(MessageKind::class)],
            'topic' => ['required', Rule::in(array_keys($kind?->topics() ?? []))],
            'rating' => [$isQuestion ? 'prohibited' : 'required', 'integer', 'between:1,5'],
            'message' => [$isQuestion ? 'required' : 'nullable', 'string', 'max:2000'],
            // We know a member already. A guest who asks something has to say where the answer goes.
            'name' => [$isQuestion && ! $user ? 'required' : 'nullable', 'string', 'max:80'],
            'email' => [$isQuestion && ! $user ? 'required' : 'nullable', 'email', 'max:255'],
        ]);

        $message = SupportMessage::create([
            ...$data,
            ...($user ? ['user_id' => $user->id, 'name' => null, 'email' => null] : ['guest' => AppTracker::guest($request)]),
            'platform' => mb_substr((string) $request->header('X-Platform'), 0, 20) ?: null,
            'app_version' => mb_substr((string) $request->header('X-App-Version'), 0, 20) ?: null,
        ]);
        $request->attributes->set('about', $message->kind->label().': '.$message->topicLabel().($message->rating ? ", {$message->rating} of 5" : ''));

        return $this->ok(status: 201);
    }
}
