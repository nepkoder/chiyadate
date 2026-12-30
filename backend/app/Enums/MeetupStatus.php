<?php

namespace App\Enums;

enum MeetupStatus: string
{
    case Upcoming = 'upcoming';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
