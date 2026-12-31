<?php

namespace Tests;

use App\Enums\Gender;
use App\Models\Invitation;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['chiya.photo_check' => ['url' => null, 'key' => null]]);
        config(['chiya.activity.path' => storage_path('framework/testing/activity-'.config('database.connections.mysql.database'))]);
        File::deleteDirectory(config('chiya.activity.path'));
    }

    protected function person(string $name, Gender $gender = Gender::Woman, array $profile = [], array $purposes = []): User
    {
        return User::factory()->ready($gender, $profile, $purposes)->create(['name' => $name]);
    }

    protected function as(User $user): static
    {
        Sanctum::actingAs($user->fresh());

        return $this;
    }

    protected function spot(): int
    {
        return Venue::query()->firstOrCreate(['name' => 'Patan Durbar cafe'], ['address' => 'Patan'])->id;
    }

    protected function invite(User $from, User $to, array $data = []): Invitation
    {
        $id = $this->as($from)->postJson('/api/v1/invitations', $data + [
            'person_id' => $to->public_id, 'purpose' => 'friendship',
            'starts_at' => now()->addDays(2)->toIso8601String(), 'venue_id' => $this->spot(),
        ])->assertCreated()->json('data.id');

        return Invitation::findOrFail($id);
    }
}
