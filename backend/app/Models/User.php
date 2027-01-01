<?php

namespace App\Models;

use App\Enums\PhotoStatus;
use App\Enums\Purpose;
use App\Enums\UserStatus;
use App\Enums\Verification;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUlids, Notifiable, SoftDeletes;

    /** @var array<int, int>|null */
    public ?array $blockedBy = null;

    protected $fillable = [
        'name', 'email', 'google_id', 'locale', 'status', 'suspended_reason', 'last_active_at', 'terms_accepted_at',
    ];

    protected $hidden = ['google_id', 'email'];

    protected $attributes = ['status' => 'active', 'verification' => 'none', 'locale' => 'en'];

    protected function casts(): array
    {
        return [
            'status' => UserStatus::class,
            'verification' => Verification::class,
            'verified_at' => 'datetime',
            'last_active_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
        ];
    }

    /** People are addressed by an unguessable ID, never by their row number. */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function preferredLocale(): string
    {
        return $this->locale;
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function interests(): BelongsToMany
    {
        return $this->belongsToMany(Interest::class);
    }

    public function teasToTry(): BelongsToMany
    {
        return $this->belongsToMany(Tea::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ProfilePhoto::class);
    }

    /** The photo other people see. */
    public function approvedPhoto(): HasOne
    {
        return $this->hasOne(ProfilePhoto::class)
            ->ofMany(['id' => 'max'], fn (Builder $q) => $q->where('status', PhotoStatus::Approved));
    }

    /** The photo its owner sees, whatever its review status. */
    public function latestPhoto(): HasOne
    {
        return $this->hasOne(ProfilePhoto::class)->latestOfMany();
    }

    public function purposeRows(): HasMany
    {
        return $this->hasMany(UserPurpose::class);
    }

    public function meetups(): BelongsToMany
    {
        return $this->belongsToMany(Meetup::class);
    }

    public function sentInvitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'sender_id');
    }

    public function receivedInvitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'recipient_id');
    }

    /** Reports other people made about this person. */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reported_id');
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    /** @return Collection<int, Purpose> */
    public function purposes(): Collection
    {
        return $this->purposeRows->pluck('purpose')->values();
    }

    /** @param array<int, string> $purposes */
    public function syncPurposes(array $purposes): void
    {
        DB::transaction(function () use ($purposes) {
            $this->purposeRows()->delete();
            $this->purposeRows()->insert(
                array_map(fn (string $p) => ['user_id' => $this->id, 'purpose' => $p], array_values(array_unique($purposes)))
            );
        });
        $this->unsetRelation('purposeRows');
    }

    public function hasCompletedProfile(): bool
    {
        return $this->profile?->completed_at !== null;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /** Photo and face were checked. Only these people are shown and can invite others. */
    public function isVerified(): bool
    {
        return $this->verification === Verification::Approved;
    }

    /** The photo admins see: the one in the app, or the newest one this person chose. Load "photos" first. */
    public function chosenPhoto(): ?ProfilePhoto
    {
        $newestFirst = $this->photos->sortByDesc('id');

        return $newestFirst->firstWhere('status', PhotoStatus::Approved) ?? $newestFirst->first();
    }

    /**
     * Call this first in a transaction that depends on what these people have planned. Whoever comes second
     * waits here, and then reads what the first one did. Always in the same order, so nobody waits in a circle.
     *
     * @param  iterable<int, int>  $ids
     */
    public static function lockTogether(iterable $ids): void
    {
        self::query()->whereKey(collect($ids)->all())->orderBy('id')->lockForUpdate()->get(['id']);
    }

    /** This person blocked the viewer, who may not read their profile any more. Asked for once in each request. */
    public function hidesFrom(?User $viewer): bool
    {
        if (! $viewer) {
            return false;
        }
        $viewer->blockedBy ??= Block::query()->where('blocked_id', $viewer->id)->pluck('blocker_id')->flip()->all();

        return isset($viewer->blockedBy[$this->id]);
    }

    /** Is there a block between these two people, in either direction? */
    public function hasBlockWith(User $other): bool
    {
        return Block::query()
            ->where(fn ($q) => $q->where('blocker_id', $this->id)->where('blocked_id', $other->id))
            ->orWhere(fn ($q) => $q->where('blocker_id', $other->id)->where('blocked_id', $this->id))
            ->exists();
    }
}
