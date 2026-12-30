<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tea extends CatalogueItem
{
    public function photoUrl(): ?string
    {
        return $this->photo_path ? url('storage/'.$this->photo_path) : null;
    }

    public function favouriteOf(): HasMany
    {
        return $this->hasMany(Profile::class, 'favourite_tea_id');
    }

    public function secondOf(): HasMany
    {
        return $this->hasMany(Profile::class, 'second_tea_id');
    }

    public function triedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
