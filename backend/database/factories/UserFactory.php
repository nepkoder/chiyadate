<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\Purpose;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'last_active_at' => now(),
        ];
    }

    /**
     * A finished profile that is open to everyone unless told otherwise.
     *
     * @param  array<string, mixed>  $profile
     * @param  array<int, string>  $purposes
     */
    public function ready(Gender $gender = Gender::Woman, array $profile = [], array $purposes = []): static
    {
        return $this->state(['verification' => 'approved', 'verified_at' => now()])->afterCreating(function (User $user) use ($gender, $profile, $purposes) {
            $user->profile()->create($profile + [
                'birth_date' => now()->subYears(26)->toDateString(),
                'gender' => $gender,
                'completed_at' => now(),
            ]);
            $user->syncPurposes($purposes ?: array_column(Purpose::cases(), 'value'));
        });
    }
}
