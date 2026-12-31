<?php

namespace Tests\Feature;

use App\Enums\Gender;
use App\Models\Admin;
use App\Models\Interest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GuestTest extends TestCase
{
    private const PHONE = '7f3a21000000000000000000000000ab';

    private function asGuest(string $phone = self::PHONE): static
    {
        return $this->withHeader('X-Guest', $phone);
    }

    private function names(string $query = ''): array
    {
        return array_column($this->getJson('/api/v1/guest/people'.$query)->assertOk()->json('data'), 'name');
    }

    public function test_guests_see_people_who_allow_it(): void
    {
        $this->person('Asha Rai', profile: ['bio' => 'Tea and hills']);
        $this->person('Members only', profile: ['show_to_guests' => false]);
        $this->person('Hidden', profile: ['is_discoverable' => false]);
        $this->person('Paused')->update(['status' => 'suspended']);
        User::factory()->create(['name' => 'No profile']);

        $this->assertSame(['Asha'], $this->names());
        $this->getJson('/api/v1/guest/people')->assertJsonPath('data.0.bio', 'Tea and hills')->assertJsonPath('data.0.age', 26);
    }

    public function test_a_guest_can_open_a_profile_but_never_its_private_details(): void
    {
        $asha = $this->person('Asha Rai', profile: ['show_age' => false]);
        $json = $this->getJson("/api/v1/guest/people/{$asha->public_id}")->assertOk()
            ->assertJsonPath('data.name', 'Asha')->assertJsonPath('data.age', null)->json('data');
        $this->assertSame([], array_intersect(['email', 'gender', 'birth_date', 'google_id'], array_keys($json)));
        $this->assertStringNotContainsString('Rai', json_encode($json));

        foreach ([['show_to_guests' => false], ['is_discoverable' => false]] as $profile) {
            $this->getJson('/api/v1/guest/people/'.$this->person('Private', profile: $profile)->public_id)->assertNotFound();
        }
    }

    public function test_guest_filters_work_and_do_not_give_away_gender_or_age(): void
    {
        $music = Interest::create(['name' => 'Music']);
        $this->person('Asha', Gender::Woman, purposes: ['networking'])->interests()->sync([$music->id]);
        $this->person('Bibek', Gender::Man, purposes: ['friendship']);

        $this->assertSame(['Asha'], $this->names('?purpose=networking'));
        $this->assertSame(['Asha'], $this->names("?interests[]={$music->id}"));
        $this->assertCount(2, $this->names('?gender=man&min_age=90'));
    }

    public function test_guests_can_browse_spots_but_every_action_needs_a_sign_in(): void
    {
        $asha = $this->person('Asha');
        $this->spot();
        $this->getJson('/api/v1/guest/spots')->assertOk()->assertJsonPath('data.0.name', 'Patan Durbar cafe');

        foreach (['discover', "people/{$asha->public_id}", 'invitations', 'meetups', 'notifications', 'me', 'badges'] as $path) {
            $this->getJson("/api/v1/$path")->assertUnauthorized();
        }
        foreach (['invitations', 'invitations/1/accept', "people/{$asha->public_id}/block", "people/{$asha->public_id}/report"] as $path) {
            $this->postJson("/api/v1/$path")->assertUnauthorized();
        }
    }

    public function test_people_choose_whether_guests_see_them(): void
    {
        $asha = $this->person('Asha');
        $choices = ['is_discoverable' => true, 'allow_invitations' => true, 'show_age' => true];
        $this->as($asha)->putJson('/api/v1/me/privacy', $choices + ['show_to_guests' => false])->assertOk()->assertJsonPath('data.privacy.show_to_guests', false);
        $this->assertSame([], $this->names());
        // An older app does not know the choice and must not change it.
        $this->as($asha)->putJson('/api/v1/me/privacy', $choices)->assertOk()->assertJsonPath('data.privacy.show_to_guests', false);
    }

    public function test_what_a_guest_does_is_in_the_activity_log(): void
    {
        $asha = $this->person('Asha Rai');
        $this->asGuest()->getJson('/api/v1/guest/people')->assertOk();
        $this->asGuest()->getJson("/api/v1/guest/people/{$asha->public_id}")->assertOk();
        $this->asGuest()->postJson('/api/v1/guest/events', ['session' => 'visit-1', 'events' => [
            ['name' => 'screen', 'screen' => 'discover', 'at' => now()->toIso8601String()],
            ['name' => 'signin_asked', 'screen' => 'person', 'detail' => 'invite', 'at' => now()->toIso8601String()],
        ]])->assertOk()->assertJsonPath('data.saved', 2);
        $this->asGuest('99999900000000000000000000000000')->getJson('/api/v1/guest/spots')->assertOk();

        $log = app(ActivityLogger::class);
        $mine = $log->read($log->today(), ['actor' => 'guest', 'search' => self::PHONE])['entries'];
        $this->assertEqualsCanonicalizing(
            ['Browsed people as a guest', 'Viewed a profile as a guest', 'Opened Discover', 'Was asked to sign in'], array_column($mine, 'label'));
        $this->assertSame(['Guest 7F3A21'], array_unique(array_column($mine, 'name')));

        $this->actingAs(Admin::create(['name' => 'Boss', 'email' => 'boss@x.test', 'password' => 'secret-pass']), 'admin');
        $this->get('/admin/activity?actor=guest')->assertOk()->assertSee('Guest 7F3A21')->assertSee('Guest 999999')->assertSee('Asha Rai')->assertSee('invite');
        $this->get('/admin/activity?search='.self::PHONE)->assertOk()->assertDontSee('Guest 999999');
        $this->get('/admin/journeys')->assertOk()->assertSee('Guest 7F3A21');
    }

    public function test_events_need_a_known_phone(): void
    {
        $body = ['session' => 'visit-1', 'events' => [['name' => 'app_open', 'at' => now()->toIso8601String()]]];
        $this->postJson('/api/v1/guest/events', $body)->assertUnprocessable();
        $this->withHeader('X-Guest', '<script>')->postJson('/api/v1/guest/events', $body)->assertUnprocessable();
        $this->assertDatabaseCount('app_events', 0);
    }

    public function test_signing_in_joins_the_guest_path_to_the_account(): void
    {
        $event = fn (string $phone) => $this->asGuest($phone)->postJson('/api/v1/guest/events', ['session' => substr($phone, 0, 8),
            'events' => [['name' => 'screen', 'screen' => 'discover', 'at' => now()->toIso8601String()]]])->assertOk();
        $event(self::PHONE);
        $event('99999900000000000000000000000000');

        $this->asGuest()->postJson('/api/v1/auth/google', ['email' => 'new@x.test', 'name' => 'New Person'])->assertCreated();

        $user = User::where('email', 'new@x.test')->sole();
        $this->assertSame(self::PHONE, DB::table('app_events')->where('user_id', $user->id)->sole()->guest);
        $this->assertSame(1, DB::table('app_events')->whereNull('user_id')->count());
        $log = app(ActivityLogger::class);
        $this->assertSame('Guest 7F3A21', $log->read($log->today(), ['action' => 'auth.google'])['entries'][0]['about']);

        // Deleting the account removes the guest part too.
        $this->as($user)->deleteJson('/api/v1/me')->assertOk();
        $this->assertDatabaseMissing('app_events', ['guest' => self::PHONE]);
    }
}
