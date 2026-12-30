<?php

namespace App\Models;

use App\Enums\Purpose;
use Illuminate\Database\Eloquent\Model;

class UserPurpose extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = ['user_id', 'purpose'];

    protected function casts(): array
    {
        return ['purpose' => Purpose::class];
    }
}
