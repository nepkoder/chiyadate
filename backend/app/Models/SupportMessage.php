<?php

namespace App\Models;

use App\Services\AppTracker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A question sent with Contact us in the app, by a member or a guest. */
class SupportMessage extends Model
{
    /** What the app may send => what an admin reads. */
    public const TOPICS = ['account' => 'Account', 'meetups' => 'Invitations and meetups', 'safety' => 'Safety', 'business' => 'Tea shop or partner', 'other' => 'Something else'];

    protected $fillable = [
        'user_id', 'guest', 'topic', 'message', 'name', 'email', 'platform', 'app_version',
        'admin_note', 'handled_by', 'handled_at',
    ];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'handled_by');
    }

    public function topicLabel(): string
    {
        return self::TOPICS[$this->topic] ?? $this->topic;
    }

    public function sender(): string
    {
        return $this->user?->name ?? $this->name ?? ($this->guest ? AppTracker::guestName($this->guest) : 'A guest');
    }

    public function replyTo(): ?string
    {
        return $this->email ?? $this->user?->email;
    }
}
