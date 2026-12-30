<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Interest extends CatalogueItem
{
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
