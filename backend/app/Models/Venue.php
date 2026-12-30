<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venue extends Model
{
    protected $fillable = [
        'name', 'address', 'description', 'opens_at', 'closes_at', 'map_url', 'photo_path', 'is_active',
    ];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function meetups(): HasMany
    {
        return $this->hasMany(Meetup::class);
    }

    /** "07:00", or null when the hours are not known. */
    public function clock(string $column): ?string
    {
        return $this->{$column} ? substr($this->{$column}, 0, 5) : null;
    }

    public function hours(): ?string
    {
        return $this->opens_at ? date('g:i a', strtotime($this->opens_at)).' – '.date('g:i a', strtotime($this->closes_at)) : null;
    }

    /** Also right for spots that close after midnight. Unknown hours never stop anyone. */
    public function isOpenAt(CarbonInterface $time): bool
    {
        if (! $this->opens_at) {
            return true;
        }
        [$at, $opens, $closes] = [$time->copy()->setTimezone(config('chiya.timezone'))->format('H:i'), $this->clock('opens_at'), $this->clock('closes_at')];

        return $closes > $opens ? $at >= $opens && $at < $closes : $at >= $opens || $at < $closes;
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? url('storage/'.$this->photo_path) : null;
    }
}
