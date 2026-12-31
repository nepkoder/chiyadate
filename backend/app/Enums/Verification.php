<?php

namespace App\Enums;

/** Is this a real person? Only approved people are shown in the app and can invite others. */
enum Verification: string
{
    case None = 'none';         // no photo or face scan yet
    case Review = 'review';     // an admin has to look
    case Approved = 'approved';
    case Rejected = 'rejected'; // a new photo and face scan are needed

    public function label(): string
    {
        return $this === self::None ? 'Not verified' : ucfirst($this->value);
    }
}
