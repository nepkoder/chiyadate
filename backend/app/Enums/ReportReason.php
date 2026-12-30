<?php

namespace App\Enums;

enum ReportReason: string
{
    case FakeProfile = 'fake_profile';
    case Harassment = 'harassment';
    case Inappropriate = 'inappropriate';
    case Underage = 'underage';
    case FeltUnsafe = 'felt_unsafe';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::FakeProfile => 'Fake profile',
            self::Harassment => 'Harassment',
            self::Inappropriate => 'Inappropriate content',
            self::Underage => 'Under 18',
            self::FeltUnsafe => 'Felt unsafe',
            self::Other => 'Something else',
        };
    }
}
