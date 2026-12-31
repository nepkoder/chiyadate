<?php

namespace App\Models;

use App\Enums\MeetupStatus;
use App\Enums\Purpose;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meetup extends Model
{
    protected $fillable = [
        'invitation_id', 'purpose', 'status', 'starts_at', 'new_starts_at', 'new_time_by', 'time_changes', 'venue_id', 'venue_name',
        'cancelled_by', 'cancel_reason', 'cancelled_at', 'day_reminder_at', 'hour_reminder_at',
    ];

    protected $attributes = ['status' => 'upcoming'];

    protected function casts(): array
    {
        return [
            'purpose' => Purpose::class,
            'status' => MeetupStatus::class,
            'starts_at' => 'datetime',
            'new_starts_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'day_reminder_at' => 'datetime',
            'hour_reminder_at' => 'datetime',
        ];
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTrashed();
    }

    /** Until the agreed time comes, both can still suggest and answer. */
    public function canMove(): bool
    {
        return $this->status === MeetupStatus::Upcoming && $this->starts_at->isFuture();
    }

    /** A new time was suggested and still waits for an answer. */
    public function hasNewTime(): bool
    {
        return $this->canMove() && $this->new_time_by !== null && $this->new_starts_at?->isFuture();
    }

    public function scopeAwaitingAnswerOf(Builder $query, User $user): void
    {
        $query->where('status', MeetupStatus::Upcoming)->where('starts_at', '>', now())
            ->where('new_starts_at', '>', now())->where('new_time_by', '!=', $user->id)
            ->whereHas('participants', fn ($q) => $q->whereKey($user->id));
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function newTimeBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'new_time_by')->withTrashed();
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
