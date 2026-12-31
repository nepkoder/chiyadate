<?php

namespace App\Models;

use App\Enums\MessageKind;
use App\Services\AppTracker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportMessage extends Model
{
    protected $fillable = [
        'user_id', 'guest', 'kind', 'topic', 'rating', 'message', 'name', 'email', 'platform', 'app_version',
        'admin_note', 'handled_by', 'handled_at',
    ];

    protected function casts(): array
    {
        return ['kind' => MessageKind::class, 'handled_at' => 'datetime'];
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
        return $this->kind->topics()[$this->topic] ?? $this->topic;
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
