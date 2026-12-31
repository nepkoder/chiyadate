<?php

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Enums\Purpose;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Invitation extends Model
{
    protected $fillable = [
        'sender_id', 'recipient_id', 'awaiting_user_id', 'purpose', 'status', 'starts_at',
        'venue_id', 'venue_name', 'message', 'expires_at', 'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'purpose' => Purpose::class,
            'status' => InvitationStatus::class,
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id')->withTrashed();
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id')->withTrashed();
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(InvitationProposal::class)->oldest('id');
    }

    public function meetup(): HasOne
    {
        return $this->hasOne(Meetup::class);
    }

    public function involves(User $user): bool
    {
        return in_array($user->id, [$this->sender_id, $this->recipient_id], true);
    }

    public function otherPerson(User $user): User
    {
        return $this->sender_id === $user->id ? $this->recipient : $this->sender;
    }

    /** Pending and still answerable, even if the scheduler has not run yet. */
    public function isOpen(): bool
    {
        return $this->status === InvitationStatus::Pending && $this->expires_at->isFuture();
    }

    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', InvitationStatus::Pending)->where('expires_at', '>', now());
    }

    /** Declined not long ago, so the sender has to wait before asking again. */
    #[Scope]
    protected function recentlyDeclined(Builder $query, int $senderId): void
    {
        $query->where('sender_id', $senderId)->where('status', InvitationStatus::Declined)
            ->where('responded_at', '>', now()->subDays(config('chiya.invitations.decline_pause_days')));
    }

    /**
     * People this sender has to leave alone for some days: they said no, or they were asked
     * again and again without an answer. Each invitation is a message on somebody's phone.
     */
    #[Scope]
    protected function pausedFor(Builder $query, int $senderId): void
    {
        $limits = config('chiya.invitations');
        $query->where('sender_id', $senderId)->select('recipient_id')->groupBy('recipient_id')->havingRaw(
            'sum(status = ? and responded_at > ?) > 0 or sum(created_at > ? and (status in (?, ?) or (status = ? and expires_at <= ?))) >= ?',
            [
                InvitationStatus::Declined->value, now()->subDays($limits['decline_pause_days']),
                now()->subDays($limits['unanswered_pause_days']), InvitationStatus::Withdrawn->value, InvitationStatus::Expired->value,
                InvitationStatus::Pending->value, now(), $limits['max_unanswered'],
            ],
        );
    }

    #[Scope]
    protected function between(Builder $query, int $a, int $b): void
    {
        $query->where(fn ($q) => $q
            ->where(fn ($w) => $w->where('sender_id', $a)->where('recipient_id', $b))
            ->orWhere(fn ($w) => $w->where('sender_id', $b)->where('recipient_id', $a)));
    }

    /** @return array<string, string> what a notification says about it */
    public function notice(User $about): array
    {
        return ['name' => $about->name, 'at' => $this->starts_at->toIso8601ZuluString(), 'place' => $this->venue_name];
    }
}
