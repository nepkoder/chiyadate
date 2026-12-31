<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A phone that may get push messages: of a person, or of a guest when there is no user. */
class DeviceToken extends Model
{
    protected $fillable = ['user_id', 'token', 'token_hash', 'platform', 'locale'];

    /** A phone belongs to whoever used it last. */
    public static function register(string $token, string $platform, string $locale, ?User $user): void
    {
        self::query()->updateOrCreate(
            ['token_hash' => hash('sha256', $token)],
            ['token' => $token, 'platform' => $platform, 'locale' => $locale, 'user_id' => $user?->id],
        );
    }

    public function scopeOfGuests(Builder $query): void
    {
        $query->whereNull('user_id');
    }
}
