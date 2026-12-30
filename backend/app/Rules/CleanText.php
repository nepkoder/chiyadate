<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Keeps contact details, links and offensive words out of public text. */
class CleanText implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $text = mb_strtolower((string) $value);

        $contact = preg_match('~https?://|www\.|\b[\w.-]+\.(com|net|org|np|me|io|co)\b|[\w.+-]+@[\w-]+~iu', $text)
            // Seven or more digits, even when spaced out. \p{Nd} covers Nepali digits too.
            || preg_match('/(?:\p{Nd}[\s().+-]*){7,}/u', $text);

        if ($contact) {
            $fail(__('Please leave out phone numbers, emails and links.'));

            return;
        }

        $words = preg_split('/[^\p{L}\p{M}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (array_intersect($words, config('chiya.blocked_words'))) {
            $fail(__('Please keep it kind and respectful.'));
        }
    }
}
