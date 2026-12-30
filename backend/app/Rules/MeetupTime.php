<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;
use Throwable;

class MeetupTime implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $limits = config('chiya.invitations');
        try {
            $time = Carbon::parse((string) $value);
        } catch (Throwable) {
            $fail(__('Please choose a valid time.'));

            return;
        }

        if ($time->lt(now()->addHours($limits['min_notice_hours']))) {
            $fail(__('Please choose a time at least :hours hours from now.', ['hours' => $limits['min_notice_hours']]));
        } elseif ($time->gt(now()->addDays($limits['max_days_ahead'] + 1))) {
            $fail(__('Please choose a time within the next :days days.', ['days' => $limits['max_days_ahead']]));
        }
    }
}
