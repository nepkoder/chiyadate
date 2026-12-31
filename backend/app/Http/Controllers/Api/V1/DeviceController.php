<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Phones that may get push messages, with or without an account. */
class DeviceController extends ApiController
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['required', Rule::in(['android', 'ios'])],
        ]);
        DeviceToken::register($data['token'], $data['platform'], app()->getLocale(), $request->user());

        return $this->ok();
    }
}
