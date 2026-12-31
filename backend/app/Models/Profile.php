<?php

namespace App\Models;

use App\Enums\Gender;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = [
        'birth_date', 'gender', 'bio',
        'meet_men', 'meet_women', 'meet_others', 'min_age', 'max_age',
        'is_discoverable', 'show_to_guests', 'allow_invitations', 'show_age',
        'favourite_tea_id', 'second_tea_id', 'completed_at',
        'latitude', 'longitude', 'located_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date:Y-m-d',
            'gender' => Gender::class,
            'meet_men' => 'boolean',
            'meet_women' => 'boolean',
            'meet_others' => 'boolean',
            'is_discoverable' => 'boolean',
            'show_to_guests' => 'boolean',
            'allow_invitations' => 'boolean',
            'show_age' => 'boolean',
            'completed_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'located_at' => 'datetime',
        ];
    }

    public function favouriteTea(): BelongsTo
    {
        return $this->belongsTo(Tea::class, 'favourite_tea_id');
    }

    public function secondTea(): BelongsTo
    {
        return $this->belongsTo(Tea::class, 'second_tea_id');
    }

    public function age(): int
    {
        return $this->birth_date->age;
    }

    /** @return array<int, string> genders this person is open to meeting */
    public function acceptedGenders(): array
    {
        return array_values(array_map(
            fn (Gender $g) => $g->value,
            array_filter(Gender::cases(), fn (Gender $g) => $this->accepts($g)),
        ));
    }

    public function accepts(Gender $gender): bool
    {
        return (bool) $this->{$gender->preferenceColumn()};
    }
}
