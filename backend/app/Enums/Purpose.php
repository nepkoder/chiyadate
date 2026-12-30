<?php

namespace App\Enums;

enum Purpose: string
{
    case Friendship = 'friendship';
    case Romantic = 'romantic';
    case CasualGuff = 'casual_guff';
    case Networking = 'networking';
    case SharedInterests = 'shared_interests';

    public function label(): string
    {
        return match ($this) {
            self::Friendship => 'Friendship',
            self::Romantic => 'Romantic',
            self::CasualGuff => 'Casual Guff',
            self::Networking => 'Networking',
            self::SharedInterests => 'Shared Interests',
        };
    }
}
