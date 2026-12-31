<?php

namespace App\Models;

use App\Enums\PhotoStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilePhoto extends Model
{
    protected $fillable = ['user_id', 'path', 'status', 'photo_check', 'face_check', 'selfie_path', 'rejection_reason', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return ['status' => PhotoStatus::class, 'photo_check' => 'array', 'face_check' => 'array', 'reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The person has done their part, and the check was not sure enough to decide alone. */
    public function scopeToReview(Builder $query): void
    {
        $query->where('status', PhotoStatus::Pending)->whereNotNull('face_check')->has('user');
    }

    public function url(): string
    {
        return url('storage/'.$this->path);
    }
}
