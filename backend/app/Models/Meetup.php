<?php

namespace App\Models;

use App\Enums\MeetupStatus;
use App\Enums\Purpose;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meetup extends Model
{
    protected $fillable = [
        'invitation_id', 'purpose', 'status', 'starts_at', 'venue_id', 'venue_name',
        'cancelled_by', 'cancel_reason', 'cancelled_at', 'day_reminder_at', 'hour_reminder_at',
    ];

    protected $attributes = ['status' => 'upcoming'];

    protected function casts(): array
    {
        return [
            'purpose' => Purpose::class,
            'status' => MeetupStatus::class,
            'starts_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'day_reminder_at' => 'datetime',
            'hour_reminder_at' => 'datetime',
        ];
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTrashed();
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by')->withTrashed();
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(MeetupFeedback::class);
    }

    /** @return array<string, string> what a notification says about it */
    public function notice(?User $about): array
    {
        return ['name' => $about?->name ?? '', 'at' => $this->starts_at->toIso8601ZuluString(), 'place' => $this->venue_name];
    }
}
