<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\ProfilePhoto;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountTest extends TestCase
{
    private const GOOGLE = ['email' => 'Asha@Gmail.com', 'name' => 'Asha', 'google_id' => 'g-1', 'photo_url' => 'https://lh3.googleusercontent.com/a/x'];

    public function test_google_details_register_once_and_then_sign_in(): void
    {
        $first = $this->postJson('/api/v1/auth/google', self::GOOGLE)->assertCreated()
            ->assertJsonPath('data.is_new', true)->assertJsonPath('data.user.email', 'asha@gmail.com')
            ->assertJsonPath('data.user.profile_complete', false);
        $this->postJson('/api/v1/auth/google', ['name' => 'Other'] + self::GOOGLE)->assertOk()
            ->assertJsonPath('data.is_new', false)->assertJsonPath('data.user.name', 'Asha');

        $this->assertSame(1, User::count());
        $this->withToken($first->json('data.token'))->getJson('/api/v1/me')->assertOk();
    }

    public function test_photo_links_outside_google_are_dropped(): void
    {
        $this->postJson('/api/v1/auth/google', ['photo_url' => 'https://evil.example/x.png'] + self::GOOGLE)->assertCreated()
            ->assertJsonPath('data.user.google_photo_url', null);
    }

    public function test_suspended_people_cannot_sign_in(): void
    {
        $user = $this->person('Asha');
        app(AccountService::class)->suspend($user, 'test');
        $this->postJson('/api/v1/auth/google', ['email' => $user->email, 'name' => 'Asha'])
            ->assertForbidden()->assertJsonPath('code', 'account_suspended');
    }

    public function test_profile_setup_requires_18_and_unlocks_the_app(): void
    {
        $user = User::factory()->create();
        $body = [
            'name' => 'Asha', 'gender' => 'woman', 'bio' => 'Loves momo',
            'interests' => [Interest::create(['name' => 'Music'])->id],
        ];
        $this->as($user)->getJson('/api/v1/discover')->assertForbidden()->assertJsonPath('code', 'profile_incomplete');
        $this->as($user)->putJson('/api/v1/me/profile', $body + ['birth_date' => now()->subYears(17)->toDateString()])->assertUnprocessable()
            ->assertJsonValidationErrors(['birth_date' => 'You must be 18 or older']);
        $this->as($user)->putJson('/api/v1/me/profile', $body + ['birth_date' => now()->subYears(25)->toDateString()])->assertOk();

        $this->as($user)->putJson('/api/v1/me/preferences', [
            'purposes' => ['friendship'], 'meet_men' => true, 'meet_women' => false, 'meet_others' => false, 'min_age' => 20, 'max_age' => 35,
        ])->assertOk()->assertJsonPath('data.profile_complete', true);
        $this->as($user)->getJson('/api/v1/discover')->assertForbidden()->assertJsonPath('code', 'not_verified');
        $user->forceFill(['verification' => 'approved'])->save();
        $this->as($user)->getJson('/api/v1/discover')->assertOk();

        // Age cannot be changed afterwards.
        $this->as($user)->putJson('/api/v1/me/profile', $body + ['birth_date' => now()->subYears(40)->toDateString()])
            ->assertOk()->assertJsonPath('data.profile.age', 25);
    }

    public function test_contact_details_and_bad_words_are_refused_in_bios(): void
    {
        $user = $this->person('Asha');
        foreach (['Call 9841-234-567', 'फोन ९८४१२३४५६७', 'me@mail.com', 'see www.x.com', 'send nudes'] as $bio) {
            $this->as($user)->putJson('/api/v1/me/profile', ['bio' => $bio])->assertJsonValidationErrors('bio');
        }
        $this->as($user)->putJson('/api/v1/me/profile', ['bio' => 'Born in 1998, 2 cups of chiya a day.'])->assertJsonMissingValidationErrors('bio');
    }

    public function test_a_new_photo_stays_private_until_approved(): void
    {
        Storage::fake('public');
        [$asha, $bibek] = [$this->person('Asha'), $this->person('Bibek')];
        $this->as($asha)->postJson('/api/v1/me/photo', ['photo' => UploadedFile::fake()->image('me.jpg', 1600, 1600)])
            ->assertOk()->assertJsonPath('data.photo.status', 'pending');
        $this->as($bibek)->getJson("/api/v1/people/{$asha->public_id}")->assertJsonPath('data.photo_url', null);

        $photo = ProfilePhoto::sole();
        $this->assertLessThanOrEqual(1080, getimagesizefromstring(Storage::disk('public')->get($photo->path))[0]);
        $photo->update(['status' => 'approved']);
        $this->as($bibek)->getJson("/api/v1/people/{$asha->public_id}")->assertJsonPath('data.photo_url', $photo->url());
        $this->as($asha)->postJson('/api/v1/me/photo', ['photo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertUnprocessable();
    }

    public function test_deleting_an_account_removes_personal_data_and_frees_the_email(): void
    {
        $user = $this->person('Asha');
        $email = $user->email;
        $this->as($user)->deleteJson('/api/v1/me')->assertOk();

        $gone = User::withTrashed()->findOrFail($user->id);
        $this->assertSame('Deleted user', $gone->name);
        $this->assertNull($gone->profile);
        $this->postJson('/api/v1/auth/google', ['email' => $email, 'name' => 'Asha'])->assertCreated();
    }

    public function test_messages_follow_the_app_language(): void
    {
        $this->withHeader('Accept-Language', 'ne')->getJson('/api/v1/me')->assertUnauthorized()
            ->assertJsonPath('message', 'कृपया फेरि साइन इन गर्नुहोस्।');
    }

    public function test_the_area_is_optional_rounded_and_can_be_removed(): void
    {
        [$asha, $bibek] = [$this->person('Asha'), $this->person('Bibek')];
        $this->as($asha)->getJson('/api/v1/me')->assertJsonPath('data.has_location', false);
        $this->as($asha)->putJson('/api/v1/me/location', ['latitude' => 27.717245, 'longitude' => 85.323959])->assertOk()->assertJsonPath('data.has_location', true);
        $this->assertSame([27.72, 85.32], [$asha->profile()->sole()->latitude, $asha->profile()->sole()->longitude]);
        $this->assertStringNotContainsString('27.7', $this->as($bibek)->getJson("/api/v1/people/{$asha->public_id}")->assertOk()->content());

        $this->as($asha)->putJson('/api/v1/me/location', ['latitude' => 127, 'longitude' => 85])->assertJsonValidationErrors('latitude');
        $this->as($asha)->deleteJson('/api/v1/me/location')->assertOk()->assertJsonPath('data.has_location', false);
    }
}
