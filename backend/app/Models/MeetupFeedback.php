<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeetupFeedback extends Model
{
    protected $table = 'meetup_feedback';

    protected $fillable = ['user_id', 'rating', 'felt_safe', 'note'];

    protected function casts(): array
    {
        return ['felt_safe' => 'boolean', 'rating' => 'integer', 'checked_at' => 'datetime'];
    }

    public function meetup(): BelongsTo
    {
        return $this->belongsTo(Meetup::class);
    }

    /** Someone did not feel safe and no admin has looked at it yet. */
    #[Scope]
    protected function needsCheck(Builder $query): void
    {
        $query->where('felt_safe', false)->whereNull('checked_at');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
