<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Feature;
use App\Models\Invitation;
use App\Models\Meetup;
use App\Models\ProfilePhoto;
use App\Models\Report;
use App\Models\Tea;
use App\Models\User;
use App\Models\Venue;
use App\Notifications\AppNotification;
use App\Notifications\FcmChannel;
use App\Services\ActivityLogger;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    private function admin(): static
    {
        return $this->actingAs(Admin::create(['name' => 'Boss', 'email' => 'boss@x.test', 'password' => 'secret-pass']), 'admin');
    }

    public function test_the_panel_needs_an_admin(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs($this->person('Asha'))->get('/admin/users')->assertRedirect('/admin/login');
        Admin::create(['name' => 'Boss', 'email' => 'boss@x.test', 'password' => 'secret-pass']);
        $this->post('/admin/login', ['email' => 'boss@x.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => 'boss@x.test', 'password' => 'secret-pass'])->assertRedirect('/admin/users');
        $this->assertAuthenticated('admin');
    }

    public function test_every_page_opens_with_real_data(): void
    {
        $this->seed(CatalogueSeeder::class);
        [$a, $b] = [$this->person('Asha'), $this->person('Bibek')];
        $invitation = $this->invite($a, $b);
        $this->as($b)->postJson("/api/v1/invitations/{$invitation->id}/accept")->assertOk();
        $this->as($a)->postJson("/api/v1/people/{$b->public_id}/report", ['reason' => 'harassment', 'details' => '<script>x</script>']);
        $this->as($b)->deleteJson('/api/v1/me')->assertOk();

        $this->admin();
        foreach (['', '/users', '/users?status=deleted', "/users/{$a->public_id}", "/users/{$b->public_id}", '/photos', '/reports', '/invitations', '/meetups',
            '/push', '/activity', '/venues', '/venues?edit=1', '/reports?status=dismissed', '/features', '/lists/teas', '/lists/interests?edit=1'] as $page) {
            $this->get('/admin'.$page)->assertOk()->assertDontSee('<script>x</script>', false);
        }
        $this->get('/admin/lists/nope')->assertNotFound();
        $this->get('/admin/lists/topics')->assertNotFound();
        $this->get('/admin/activity?date=../../.env')->assertNotFound();
    }

    public function test_activity_is_written_to_a_daily_file_and_shown(): void
    {
        [$a, $b] = [$this->person('Asha'), $this->person('Bibek')];
        $this->invite($a, $b, ['message' => 'A private note']);
        $this->as($a)->getJson('/api/v1/badges');
        $this->as($a)->postJson('/api/v1/invitations', ['person_id' => $b->public_id]);

        $log = app(ActivityLogger::class);
        $entries = $log->read($log->today())['entries'];
        $this->assertCount(2, $entries); // background polling is not logged
        $this->assertSame([422, 201], array_column($entries, 'status'));
        $this->assertStringContainsString('Bibek', $entries[1]['about']);
        $this->assertStringNotContainsString('private note', file_get_contents($log->path($log->today())));
        $this->assertSame(1, $log->read($log->today(), ['failed' => true])['total']);

        $this->admin()->get('/admin/activity')->assertSee('Sent an invitation')->assertSee('Asha')->assertSee('activity-'.$log->today().'.log');
        $this->get('/admin/activity/'.$log->today().'/download')->assertOk()->assertDownload();
    }

    public function test_the_log_pages_newest_first(): void
    {
        $log = app(ActivityLogger::class);
        foreach (range(1, 25) as $i) {
            $log->write('x', "n{$i}", null);
        }
        $this->assertSame(['n25', 'n24'], array_column($log->read($log->today(), [], 1, 2)['entries'], 'label'));
        $this->assertSame(['n5', 'n4', 'n3', 'n2', 'n1'], array_column($log->read($log->today(), [], 3, 10)['entries'], 'label'));
    }

    public function test_photo_review_and_suspension_from_a_report(): void
    {
        Storage::fake('public');
        [$a, $b] = [$this->person('Asha'), $this->person('Bibek')];
        $old = ProfilePhoto::create(['user_id' => $a->id, 'path' => 'profiles/1.jpg', 'status' => 'approved']);
        $new = ProfilePhoto::create(['user_id' => $a->id, 'path' => 'profiles/2.jpg']);
        $report = Report::create(['reporter_id' => $a->id, 'reported_id' => $b->id, 'reason' => 'harassment']);
        $b->createToken('phone');

        $this->admin()->post("/admin/photos/{$new->id}/approve")->assertRedirect();
        $this->assertModelMissing($old);
        $this->assertSame('approved', $new->fresh()->status->value);

        $this->put("/admin/reports/{$report->id}", ['decision' => 'suspend'])->assertRedirect();
        $this->assertFalse($b->fresh()->isActive());
        $this->assertSame(0, $b->tokens()->count());
    }

    public function test_messages_reach_the_chosen_people_and_their_phones(): void
    {
        $asha = $this->person('Asha');
        $asha->update(['locale' => 'ne']);
        User::factory()->create(['name' => 'Unfinished']);
        $asha->deviceTokens()->create(['token' => 'good', 'token_hash' => 'a', 'platform' => 'android']);
        $asha->deviceTokens()->create(['token' => 'gone', 'token_hash' => 'b', 'platform' => 'android']);

        config(['chiya.firebase' => ['project_id' => 'demo', 'credentials' => __FILE__]]);
        Cache::put('fcm.token', 'token');
        Http::fake(fn ($request) => Http::response([], $request['message']['token'] === 'gone' ? 404 : 200));

        $message = ['title' => 'Hello', 'body' => 'News', 'title_ne' => 'नमस्ते', 'body_ne' => 'समाचार'];
        $this->admin()->post('/admin/push', $message + ['audience' => 'person', 'email' => $asha->email])->assertSessionHasNoErrors();
        Http::assertSent(fn ($r) => $r['message']['notification']['title'] === 'नमस्ते' && str_contains($r->url(), '/projects/demo/'));
        $this->assertSame(['good'], $asha->deviceTokens()->pluck('token')->all()); // uninstalled phone removed

        $this->post('/admin/push', $message + ['audience' => 'incomplete'])->assertSessionHasNoErrors();
        $this->assertSame([1, 1], User::orderBy('id')->get()->map(fn ($u) => $u->notifications()->count())->all());
        $this->post('/admin/push', $message + ['audience' => 'person', 'email' => 'nobody@x.test'])->assertSessionHasErrors('audience');
        $this->assertTrue(FcmChannel::isConfigured());
        $this->assertSame('Chiya confirmed', AppNotification::text('invitation_accepted', ['name' => 'A'], 'en')['title']);
    }

    public function test_admin_lists_and_features_change_what_the_app_gets(): void
    {
        $this->seed(CatalogueSeeder::class);
        $this->getJson('/api/v1/catalogue')->assertOk()->assertJsonCount(2, 'data.features')->assertJsonCount(10, 'data.teas')->assertJsonMissingPath('data.topics');
        $this->admin()->post('/admin/lists/teas', ['name' => 'Tulsi Chiya', 'name_ne' => 'तुलसी चिया', 'sort_order' => 11, 'is_active' => 1])->assertSessionHasNoErrors();
        $group = Feature::firstWhere('key', 'group_chiya');
        $this->put("/admin/features/{$group->id}", ['status' => 'live'])->assertSessionHasErrors('status');
        $this->put("/admin/features/{$group->id}", ['status' => 'soon'])->assertSessionHasNoErrors();
        $this->getJson('/api/v1/catalogue')->assertJsonCount(3, 'data.features')->assertJsonCount(11, 'data.teas');
    }

    public function test_demo_data_can_be_removed_without_touching_anything_else(): void
    {
        Storage::fake('public');
        $this->seed([CatalogueSeeder::class, DemoSeeder::class]);
        $real = $this->person('Real');
        $admins = Admin::count();
        $this->assertSame(13, User::count());

        $this->artisan('chiya:clear-demo --force')->assertSuccessful();
        $this->assertSame(['Real'], User::withTrashed()->pluck('name')->all());
        $this->assertSame([0, 0, 0, 0], [Invitation::count(), Meetup::count(), Venue::count(), Report::count()]);
        $this->assertSame($admins, Admin::count());
        $this->assertNotNull($real->fresh()->profile);
    }

    public function test_meetups_can_be_filtered_by_nepal_days(): void
    {
        [$a, $b] = [$this->person('Asha'), $this->person('Bibek')];
        foreach (['2030-01-10 18:20:00' => 'Late Jan 11 cafe', '2030-01-10 18:10:00' => 'Jan 10 cafe'] as $utc => $place) {
            Meetup::create(['purpose' => 'friendship', 'starts_at' => $utc, 'venue_name' => $place])->participants()->attach([$a->id, $b->id]);
        }
        $this->admin();
        // 18:15 UTC is midnight in Kathmandu.
        $this->get('/admin/meetups?from=2030-01-11&to=2030-01-11')->assertOk()->assertSee('Late Jan 11 cafe')->assertDontSee('Jan 10 cafe');
        $this->get('/admin/meetups?from=2030-01-11&to=2030-01-10')->assertSee('Late Jan 11 cafe')->assertSee('Jan 10 cafe');
        $this->get('/admin/meetups?from=2030-99-11&to=x')->assertOk()->assertSee('Jan 10 cafe');
        $this->get("/admin/users/{$a->public_id}", ['X-Drawer' => '1'])->assertOk()->assertSee('Bibek')->assertDontSee('<html', false);
    }

    public function test_a_tea_photo_reaches_the_app(): void
    {
        Storage::fake('public');
        $this->admin();
        $tea = ['name' => 'Tongba', 'sort_order' => 1, 'is_active' => 1];
        $this->post('/admin/lists/teas', $tea + ['photo' => UploadedFile::fake()->image('tea.jpg', 1600, 900)])->assertSessionHasNoErrors();
        $saved = Tea::query()->where('name', 'Tongba')->sole();
        Storage::disk('public')->assertExists($saved->photo_path);
        $url = collect($this->getJson('/api/v1/catalogue')->assertOk()->json('data.teas'))->firstWhere('name', 'Tongba')['photo_url'];
        $this->assertStringEndsWith($saved->photo_path, $url);

        $this->put("/admin/lists/teas/{$saved->id}", $tea + ['remove_photo' => '1']);
        Storage::disk('public')->assertMissing($saved->photo_path);
        $this->assertNull($saved->fresh()->photo_path);
    }

    public function test_forms_sent_in_place_get_the_next_address_and_keep_their_message(): void
    {
        $form = ['name' => 'Chess', 'sort_order' => 1, 'is_active' => 1];
        $this->post('/admin/lists/interests', $form, ['X-In-Place' => '1'])->assertOk()->assertJson(['to' => route('admin.login')]);

        $this->actingAs(Admin::create(['name' => 'Boss', 'email' => 'boss@x.test', 'password' => 'secret-pass']), 'admin');
        $this->post('/admin/lists/interests', $form, ['X-In-Place' => '1'])->assertOk()->assertJson(['to' => route('admin.catalogue.index', 'interests')]);
        $this->get('/admin/lists/interests')->assertSee('Chess saved.');

        $this->from('/admin/lists/interests')->post('/admin/lists/interests', $form, ['X-In-Place' => '1'])->assertJson(['to' => url('/admin/lists/interests')]);
        $this->get('/admin/lists/interests')->assertSee('already been taken');
        $this->post('/admin/lists/interests', ['name' => 'Ludo'] + $form)->assertRedirect(); // still works without script
    }

    public function test_terms_and_privacy_are_public_and_edited_in_the_admin(): void
    {
        $this->get('/terms')->assertOk()->assertSee('Terms and conditions')->assertSee('18 or older')->assertSee('href="/child-safety"', false);
        $this->get('/privacy?lang=en')->assertSee('href="/child-safety"', false)->assertSee('href="/delete-account"', false)->assertSee('advertising ID');
        $this->get('/privacy?lang=ne&app=1&theme=dark')->assertOk()->assertSee('data-theme="dark"', false)->assertSee('पछिल्लो परिवर्तन');
        $this->get('/anything-else')->assertNotFound();
        $this->put('/admin/legal/terms', ['body_en' => 'x', 'body_ne' => 'x'])->assertRedirect(route('admin.login'));

        $this->admin()->get('/admin/legal/terms')->assertOk()->assertSee('What people see');
        $this->put('/admin/legal/terms', ['body_en' => "## Be kind\n<script>alert(1)</script>", 'body_ne' => 'शिष्ट बन्नुहोस्'])->assertSessionHasNoErrors();
        $this->get('/terms')->assertSee('<h2>Be kind</h2>', false)->assertDontSee('<script>alert', false);
        $this->get('/terms?lang=ne')->assertSee('शिष्ट बन्नुहोस्');
    }

    /** Their addresses are in the Play Console: they must keep working without an account. */
    public function test_google_play_finds_the_child_safety_and_deletion_pages(): void
    {
        $this->get('/child-safety?lang=en')->assertOk()->assertSee('child sexual abuse and exploitation (CSAE)')->assertSee('1098')->assertSee(config('chiya.support_email'));
        $this->get('/delete-account?lang=en')->assertOk()->assertSee('Without the app')->assertSee('<ol>', false)->assertSee(config('chiya.support_email'));
        $this->get('/child-safety?lang=ne')->assertOk()->assertSee('बाल सुरक्षा मापदण्ड');
        $this->get('/terms?app=1&lang=en')->assertDontSee('>Child safety standards<', false); // the app itself opens only two pages
        $this->admin()->get('/admin/legal/terms')->assertOk()->assertDontSee('Child safety standards');
        $this->get('/admin/legal/child-safety')->assertNotFound();
    }
}
