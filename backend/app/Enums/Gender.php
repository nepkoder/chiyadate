<?php

namespace App\Enums;

enum Gender: string
{
    case Man = 'man';
    case Woman = 'woman';
    case Other = 'other';
    case Undisclosed = 'undisclosed';

    public function label(): string
    {
        return match ($this) {
            self::Man => 'Man',
            self::Woman => 'Woman',
            self::Other => 'Non-binary / other',
            self::Undisclosed => 'Prefer not to say',
        };
    }

    /** The "who I want to meet" column that accepts this gender. */
    public function preferenceColumn(): string
    {
        return match ($this) {
            self::Man => 'meet_men',
            self::Woman => 'meet_women',
            self::Other, self::Undisclosed => 'meet_others',
        };
    }
}
