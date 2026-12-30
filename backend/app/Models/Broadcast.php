<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A notification an admin sent, kept as a history. */
class Broadcast extends Model
{
    protected $fillable = ['admin_id', 'audience', 'title', 'body', 'people'];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
