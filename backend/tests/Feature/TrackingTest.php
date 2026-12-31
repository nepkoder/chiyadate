<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Block;
use App\Models\Meetup;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    private function admin(): static
    {
        return $this->actingAs(Admin::create(['name' => 'Boss', 'email' => 'boss@x.test', 'password' => 'secret-pass']), 'admin');
    }

    private function send(array $events, string $session = 'visit-1')
    {
        return $this->postJson('/api/v1/events', ['session' => $session, 'events' => array_map(fn ($e) => $e + ['at' => now()->subMinute()->toIso8601String()], $events)]);
    }

    public function test_app_events_reach_the_database_the_daily_file_and_the_flow_page(): void
    {
        $asha = $this->person('Asha');
        $asha->update(['last_active_at' => now()->subHours(2)]);
        $this->as($asha);
        $this->send([
            ['name' => 'screen', 'screen' => 'discover', 'at' => now()->subSeconds(90)->toIso8601String()], ['name' => 'screen', 'screen' => 'create', 'at' => now()->subSeconds(60)->toIso8601String()],
            ['name' => 'create_step', 'screen' => 'create', 'detail' => 'purpose'],
        ])->assertOk()->assertJsonPath('data.saved', 3);

        $this->assertDatabaseHas('app_events', ['user_id' => $asha->id, 'name' => 'create_step', 'detail' => 'purpose']);
        $this->assertDatabaseHas('app_visits', ['user_id' => $asha->id]);
        $log = app(ActivityLogger::class);
        $this->assertContains('Opened Discover', array_column($log->read($log->today(), ['search' => 'Asha'])['entries'], 'label'));

        $this->admin()->get('/admin/journeys')->assertOk()->assertSee('Where they go next')->assertSee('100%')->assertSeeInOrder(['Visits with invite sent', '0.0%']);
        $this->get("/admin/users/{$asha->public_id}")->assertOk()->assertSee('Reached an invitation step');
    }

    public function test_unknown_events_and_guests_are_refused_and_wrong_clocks_are_corrected(): void
    {
        $this->send([['name' => 'app_open']])->assertUnauthorized();
        $this->as($this->person('Asha'));
        $this->send([['name' => 'made_up']])->assertUnprocessable();
        $this->send([['name' => 'screen']])->assertUnprocessable();
        $this->send([['name' => 'app_open', 'at' => '2040-01-01T00:00:00Z']])->assertOk();
        $this->assertTrue(now()->addMinute()->isAfter(DB::table('app_events')->value('happened_at')));
    }

    public function test_a_deleted_account_leaves_no_path_behind(): void
    {
        $asha = $this->person('Asha');
        $this->as($asha);
        $this->send([['name' => 'app_open']])->assertOk();
        $this->deleteJson('/api/v1/me')->assertSuccessful();
        $this->assertDatabaseCount('app_events', 0);
    }

    public function test_safety_pages_show_warning_signs(): void
    {
        [$asha, $bibek, $chandra] = [$this->person('Asha'), $this->person('Bibek'), $this->person('Chandra')];
        $meetup = Meetup::create(['purpose' => 'friendship', 'status' => 'completed', 'starts_at' => now()->subDay(), 'venue_name' => 'Cafe']);
        $meetup->participants()->attach([$asha->id, $bibek->id]);
        $feedback = $meetup->feedback()->create(['user_id' => $asha->id, 'rating' => 1, 'felt_safe' => false, 'note' => 'Followed me home.']);
        Block::create(['blocker_id' => $asha->id, 'blocked_id' => $bibek->id]);
        Block::create(['blocker_id' => $chandra->id, 'blocked_id' => $bibek->id]);

        $this->admin()->get('/admin/watch')->assertOk()->assertSee('Bibek')->assertDontSee('Asha')->assertDontSee('Chandra');
        $this->get('/admin/blocks?show=repeated')->assertOk()->assertSee('Bibek');
        $this->get('/admin')->assertOk()->assertSee('Bibek was blocked by 2 people');
        $this->get('/admin/feedback?show=unsafe')->assertOk()->assertSee('Followed me home.')->assertSee('Mark as checked');
        $this->post("/admin/feedback/{$feedback->id}/check")->assertRedirect();
        $this->get('/admin/feedback')->assertDontSee('Mark as checked');
    }

    public function test_exports_respect_filters_and_defuse_formulas(): void
    {
        $this->person('=HYPERLINK("x")');
        $this->person('Bibek');
        $csv = $this->admin()->get('/admin/users/export?search=HYPER')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('Bibek', $csv);
        $this->get('/admin/invitations/export')->assertOk();
        $this->get('/admin/meetups/export')->assertOk();
    }

    public function test_admins_can_be_managed(): void
    {
        $this->admin();
        $me = Admin::sole();
        $this->put('/admin/admins/password', ['current' => 'wrong', 'new' => 'brand-new-pass', 'new_confirmation' => 'brand-new-pass'])->assertSessionHasErrorsIn('password', 'current');
        $this->put('/admin/admins/password', ['current' => 'secret-pass', 'new' => 'brand-new-pass', 'new_confirmation' => 'brand-new-pass'])->assertSessionHasNoErrors();
        $this->assertTrue(password_verify('brand-new-pass', $me->fresh()->password));
        $this->post('/admin/admins', ['name' => 'Mina', 'email' => 'mina@x.test', 'password' => 'another-pass']);
        $mina = Admin::where('email', 'mina@x.test')->sole();
        $this->delete("/admin/admins/{$me->id}")->assertSessionHas('problem');
        $this->delete("/admin/admins/{$mina->id}");
        $this->assertModelMissing($mina);
        $this->get('/admin/admins')->assertOk()->assertSee('boss@x.test')->assertDontSee('mina@x.test');
    }
}
