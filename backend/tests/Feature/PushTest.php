<?php

namespace Tests\Feature;

use App\Jobs\SendPush;
use App\Models\Admin;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PushTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['chiya.firebase' => ['project_id' => 'demo', 'credentials' => __FILE__]]);
        Cache::put('fcm.token', 'token');
    }

    private function phone(User $user, string $token): User
    {
        $this->as($user)->postJson('/api/v1/me/devices', ['token' => $token, 'platform' => 'android'])->assertOk();

        return $user;
    }

    /** @return array<int, array<string, mixed>> what Firebase was asked to send, oldest first */
    private function pushed(): array
    {
        return Http::recorded()->map(fn ($pair) => $pair[0]['message'])->all();
    }

    public function test_request_new_time_and_acceptance_reach_the_other_phone(): void
    {
        Http::fake(['fcm.googleapis.com/*' => Http::response()]);
        $this->travelTo(Carbon::parse('2030-01-01 06:00', 'Asia/Kathmandu'));
        $asha = $this->phone($this->person('Asha'), 'asha-phone');
        $bibek = $this->phone($this->person('Bibek'), 'bibek-phone');
        $bibek->update(['locale' => 'ne']);

        $invitation = $this->invite($asha, $bibek, ['starts_at' => '2030-01-04T10:15:00Z']);
        $this->as($bibek)->postJson("/api/v1/invitations/{$invitation->id}/suggest", ['starts_at' => '2030-01-05T11:15:00Z'])->assertOk();
        $meetup = $this->as($asha)->postJson("/api/v1/invitations/{$invitation->id}/accept")->assertOk()->json('data.id');

        [$request, $newTime, $accepted] = $this->pushed();
        $this->assertCount(3, $this->pushed()); // only the other person, once each

        $this->assertSame('bibek-phone', $request['token']);
        $this->assertSame('नयाँ चिया निम्ता', $request['notification']['title']);
        $this->assertStringContainsString('४:००', $request['notification']['body']);
        $this->assertSame(['type' => 'invitation_received', 'target' => 'invitation', 'target_id' => (string) $invitation->id], $request['data']);

        $this->assertSame('asha-phone', $newTime['token']);
        $this->assertSame('Bibek suggested a new time: Sat, 5 Jan, 5:00 PM, Patan Durbar cafe.', $newTime['notification']['body']);
        $this->assertSame($request['android']['notification']['tag'], $newTime['android']['notification']['tag']);

        $this->assertSame('bibek-phone', $accepted['token']);
        $this->assertSame(['type' => 'invitation_accepted', 'target' => 'meetup', 'target_id' => (string) $meetup], $accepted['data']);

        // The same messages stay in the history of each person.
        $this->assertSame(
            ['invitation_accepted', 'invitation_received'],
            collect($this->as($bibek)->getJson('/api/v1/notifications')->assertOk()->json('data'))->pluck('type')->sort()->values()->all(),
        );
        $this->as($asha)->getJson('/api/v1/notifications')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.body', $newTime['notification']['body']);
    }

    public function test_a_failed_push_is_tried_again_and_never_blocks_the_invitation(): void
    {
        [$asha, $bibek] = [$this->person('Asha'), $this->phone($this->person('Bibek'), 'bibek-phone')];
        Http::fake(fn () => throw new ConnectionException('down'));
        $this->invite($asha, $bibek);
        $this->assertSame(1, $bibek->notifications()->count());

        Http::swap(new Factory);
        Http::fake(['*' => Http::sequence()->push([], 503)->push([], 401)->push([], 400)]);
        $job = fn () => tap((new SendPush($bibek->deviceTokens()->sole()->id, $bibek->id, []))->withFakeQueueInteractions())->handle();
        $job()->assertReleased(10);
        $job()->assertReleased(10);
        $this->assertFalse(Cache::has('fcm.token')); // a refused key is fetched again
        Cache::put('fcm.token', 'token');
        $job()->assertNotReleased();
    }

    public function test_a_phone_only_gets_messages_of_who_is_signed_in(): void
    {
        Http::fake(['*' => Http::response()]);
        $asha = $this->phone($this->person('Asha'), 'shared');
        $device = $asha->deviceTokens()->sole();
        $this->phone($this->person('Bibek'), 'shared');

        (new SendPush($device->id, $asha->id, []))->handle();
        Http::assertNothingSent();
    }

    public function test_messages_saved_before_times_were_added_still_read_well(): void
    {
        $this->assertSame('Asha invited you for Chiya.', AppNotification::text('invitation_received', ['name' => 'Asha'], 'en')['body']);
        foreach (AppNotification::TEXTS as $key => $texts) {
            foreach (array_slice($texts, 0) as $text) {
                $this->assertNotSame($text, __($text, [], 'ne'), "{$key} has no Nepali text");
            }
            $full = AppNotification::text($key, ['name' => 'Asha', 'at' => '2030-01-05T11:15:00Z', 'place' => 'Patan'], 'ne');
            $this->assertDoesNotMatchRegularExpression('/:[a-z]/', implode(' ', $full));
        }
    }

    public function test_the_admin_reaches_guests_members_or_both(): void
    {
        Http::fake(['*' => Http::response()]);
        $this->withHeader('Accept-Language', 'ne')->postJson('/api/v1/guest/devices', ['token' => 'guest-phone', 'platform' => 'android'])->assertOk();
        $asha = $this->phone($this->person('Asha'), 'asha-phone');
        $this->actingAs(Admin::query()->create(['name' => 'Admin', 'email' => 'admin@test.np', 'password' => 'secret-password']), 'admin');
        $send = function (string $audience) {
            $before = Http::recorded()->count();
            $this->post('/admin/push', ['audience' => $audience, 'title' => 'Hello', 'body' => "For {$audience}", 'title_ne' => 'नमस्ते', 'body_ne' => 'खबर'])->assertSessionHasNoErrors();

            return array_column(array_column(array_slice($this->pushed(), $before), 'notification', 'token'), 'title');
        };

        $this->assertSame(['नमस्ते'], $send('guests'));
        $this->assertSame(0, $asha->notifications()->count());
        $this->assertSame(['Hello'], $send('everyone'));
        $this->assertEqualsCanonicalizing(['Hello', 'नमस्ते'], $send('all'));
        $this->assertSame(2, $asha->notifications()->count());
        $this->get('/admin/push')->assertOk()->assertSee('Guests, not signed in')->assertSee('Phones of guests');

        // Signing in moves the phone from the guest to the person, signing out and going on moves it back.
        $this->phone($asha, 'guest-phone');
        $this->post('/admin/push', ['audience' => 'guests', 'title' => 'Hi', 'body' => 'Again'])->assertSessionHasErrors('audience');
        config(['chiya.firebase.project_id' => null]);
        $this->post('/admin/push', ['audience' => 'guests', 'title' => 'Hi', 'body' => 'Again'])->assertSessionHasErrors(['audience' => 'Guests only get push messages, and the push service is not set up yet.']);
    }
}
