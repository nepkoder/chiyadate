<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/** A problem we can explain to the person using the app. */
class ApiException extends Exception
{
    public function __construct(string $message, public readonly int $status = 422, public readonly string $reason = 'not_allowed')
    {
        parent::__construct($message);
    }

    public function report(): bool
    {
        return true; // expected outcome, nothing to log
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => $this->reason], $this->status);
    }
}
