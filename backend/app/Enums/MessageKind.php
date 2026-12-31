<?php

namespace App\Enums;

/** What people send to the team from the app: feedback about it, or a question. */
enum MessageKind: string
{
    case Feedback = 'feedback';
    case Contact = 'contact';

    public function label(): string
    {
        return $this === self::Feedback ? 'App feedback' : 'Question';
    }

    /** @return array<string, string> what the app may send => what an admin reads */
    public function topics(): array
    {
        return match ($this) {
            self::Feedback => ['idea' => 'An idea', 'problem' => 'A problem', 'praise' => 'Something they like', 'other' => 'Something else'],
            self::Contact => ['account' => 'Account', 'meetups' => 'Invitations and meetups', 'safety' => 'Safety', 'business' => 'Tea shop or partner', 'other' => 'Something else'],
        };
    }
}
