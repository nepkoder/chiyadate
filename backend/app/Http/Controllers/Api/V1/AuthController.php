<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Middleware\SetLocale;
use App\Http\Resources\MeResource;
use App\Services\AppTracker;
use App\Services\GoogleSignInService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends ApiController
{
    public function google(Request $request, GoogleSignInService $google, AppTracker $tracker): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:60'],
            'google_id' => ['nullable', 'string', 'max:128'],
            'photo_url' => ['nullable', 'url:https', 'max:512'],
            'device' => ['nullable', 'string', 'max:60'],
        ]);

        $result = $google->handle($data, SetLocale::from($request), $data['device'] ?? 'mobile');
        $request->attributes->set('actor', $result['user']);
        if ($guest = AppTracker::guest($request)) {
            $tracker->claim($guest, $result['user']);
            $request->attributes->set('about', AppTracker::guestName($guest));
        }

        return $this->ok([
            'token' => $result['token'],
            'is_new' => $result['is_new'],
            'user' => new MeResource($result['user']->load(MeResource::RELATIONS)),
        ], status: $result['is_new'] ? 201 : 200);
    }

    public function logout(Request $request): JsonResponse
    {
        if ($token = $request->input('device_token')) {
            $request->user()->deviceTokens()->where('token_hash', hash('sha256', (string) $token))->delete();
        }
        $request->user()->currentAccessToken()->delete();

        return $this->ok();
    }
}
