<?php

namespace Tests\Feature;

use App\Models\Meetup;
use App\Models\Venue;
use App\Services\InvitationService;
use App\Services\MeetupService;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    public function test_the_whole_journey_from_invitation_to_feedback(): void
    {
        [$a, $b] = [$this->person('Asha'), $this->person('Bibek')];
        $invitation = $this->invite($a, $b, ['message' => 'Chiya and books?']);

        $this->as($b)->getJson('/api/v1/invitations?box=received')->assertOk()
            ->assertJsonPath('data.0.person.name', 'Asha')->assertJsonPath('data.0.can_answer', true)->assertJsonPath('data.0.message', 'Chiya and books?');
        $this->as($b)->getJson('/api/v1/badges')->assertJsonPath('data', ['notifications' => 1, 'invitations' => 1, 'meetups' => 0, 'invites' => ['left' => 5, 'per_day' => 5]]);

        // Bibek suggests another time, so now it is Asha's turn.
        $newTime = now()->addDays(3)->startOfHour();
        $this->as($b)->postJson("/api/v1/invitations/{$invitation->id}/suggest", ['starts_at' => $newTime->toIso8601String()])
            ->assertOk()->assertJsonPath('data.can_answer', false)->assertJsonPath('data.time_changed', true);
        $this->as($b)->postJson("/api/v1/invitations/{$invitation->id}/accept")->assertConflict()->assertJsonPath('code', 'not_your_turn');

        $meetupId = $this->as($a)->postJson("/api/v1/invitations/{$invitation->id}/accept")->assertOk()
            ->assertJsonPath('data.starts_at', $newTime->utc()->toIso8601ZuluString())->json('data.id');
        $this->as($a)->postJson("/api/v1/invitations/{$invitation->id}/accept")->assertConflict();
        $this->as($b)->getJson('/api/v1/meetups?status=upcoming')->assertJsonPath('data.0.people.0.name', 'Asha');
        $this->as($b)->postJson("/api/v1/meetups/{$meetupId}/feedback", ['rating' => 5, 'felt_safe' => true])->assertUnprocessable();

        $this->travelTo($newTime->copy()->addHours(4));
        app(MeetupService::class)->completeFinished();
        $this->as($b)->postJson("/api/v1/meetups/{$meetupId}/feedback", ['rating' => 5, 'felt_safe' => true, 'note' => 'Lovely'])->assertOk();
        $this->as($b)->getJson('/api/v1/meetups?status=completed')->assertJsonPath('data.0.feedback.rating', 5);
        $this->as($a)->getJson("/api/v1/meetups/{$meetupId}")->assertJsonPath('data.feedback', null); // private
    }

    public function test_invitations_respect_the_recipient(): void
    {
        $a = $this->person('Asha');
        $send = fn ($to, $data = []) => $this->as($a)->postJson('/api/v1/invitations', $data + [
            'person_id' => $to->public_id, 'purpose' => 'romantic', 'starts_at' => now()->addDay()->toIso8601String(), 'venue_id' => $this->spot()]);

        $send($this->person('Friends only', purposes: ['friendship']))->assertUnprocessable()->assertJsonPath('code', 'purpose_mismatch');
        $send($this->person('Paused', profile: ['allow_invitations' => false]))->assertUnprocessable()->assertJsonPath('code', 'unavailable');

        $b = $this->person('Bibek');
        $send($b, ['starts_at' => now()->addMinutes(10)->toIso8601String()])->assertJsonValidationErrors('starts_at');
        $send($b, ['starts_at' => now()->addDays(60)->toIso8601String()])->assertJsonValidationErrors('starts_at');
        $send($b, ['message' => 'text me 9841234567'])->assertJsonValidationErrors('message');
        $send($b)->assertCreated();
        $send($b)->assertConflict()->assertJsonPath('code', 'already_open');
        $this->as($b)->postJson('/api/v1/invitations', ['person_id' => $a->public_id, 'purpose' => 'romantic',
            'starts_at' => now()->addDay()->toIso8601String(), 'venue_id' => $this->spot()])->assertConflict();
    }

    public function test_decline_withdraw_and_cooling_off(): void
    {
        [$a, $b, $c] = [$this->person('Asha'), $this->person('Bibek'), $this->person('Chandra')];
        $one = $this->invite($a, $b);
        $this->as($c)->postJson("/api/v1/invitations/{$one->id}/accept")->assertNotFound(); // not theirs
        $this->as($b)->postJson("/api/v1/invitations/{$one->id}/withdraw")->assertForbidden();
        $this->as($b)->postJson("/api/v1/invitations/{$one->id}/decline")->assertOk()->assertJsonPath('data.status', 'declined');
        $this->as($a)->postJson('/api/v1/invitations', ['person_id' => $b->public_id, 'purpose' => 'friendship',
            'starts_at' => now()->addDay()->toIso8601String(), 'venue_id' => $this->spot()])->assertJsonPath('code', 'declined_recently');

        $two = $this->invite($a, $c);
        $this->as($a)->postJson("/api/v1/invitations/{$two->id}/withdraw")->assertOk()->assertJsonPath('data.status', 'withdrawn');
    }

    public function test_a_closed_spot_cannot_be_chosen(): void
    {
        $spot = Venue::query()->create(['name' => 'Garden Cup', 'address' => 'Lazimpat', 'opens_at' => '09:00', 'closes_at' => '20:00']);
        $at = fn (string $clock) => now('Asia/Kathmandu')->addDays(2)->setTimeFromTimeString($clock)->toIso8601String();
        [$a, $b] = [$this->person('Asha'), $this->person('Bibek')];
        $send = fn (string $clock) => $this->as($a)->postJson('/api/v1/invitations', ['person_id' => $b->public_id, 'purpose' => 'friendship', 'starts_at' => $at($clock), 'venue_id' => $spot->id]);

        $send('08:30')->assertUnprocessable()->assertJsonPath('code', 'spot_closed');
        $send('20:00')->assertUnprocessable();
        $id = $send('09:00')->assertCreated()->assertJsonPath('data.venue.opens_at', '09:00')->json('data.id');
        $this->as($b)->postJson("/api/v1/invitations/{$id}/suggest", ['starts_at' => $at('21:00')])->assertJsonPath('code', 'spot_closed');
        $this->as($b)->postJson("/api/v1/invitations/{$id}/suggest", ['starts_at' => $at('19:30')])->assertOk();

        $late = new Venue(['opens_at' => '18:00:00', 'closes_at' => '01:00:00']);
        $this->assertTrue($late->isOpenAt(now('Asia/Kathmandu')->setTime(0, 30)));
        $this->assertFalse($late->isOpenAt(now('Asia/Kathmandu')->setTime(12, 0)));
    }

    public function test_nobody_can_be_in_two_places_at_once(): void
    {
        [$a, $b, $c] = [$this->person('Asha'), $this->person('Bibek'), $this->person('Chandra')];
        $time = now()->addDays(2)->startOfMinute();
        $data = ['starts_at' => $time->toIso8601String()];
        [$one, $two] = [$this->invite($a, $b, $data), $this->invite($a, $c, $data)]; // asking several people is fine

        $this->as($b)->postJson("/api/v1/invitations/{$one->id}/accept")->assertOk();
        $this->as($c)->postJson("/api/v1/invitations/{$two->id}/accept")->assertConflict()->assertJsonPath('code', 'they_are_busy');
        $this->as($b)->postJson('/api/v1/invitations', ['person_id' => $c->public_id, 'purpose' => 'friendship', 'venue_id' => $this->spot(),
            'starts_at' => $time->copy()->addMinutes(30)->toIso8601String()])->assertConflict()->assertJsonPath('code', 'you_are_busy');

        $this->as($c)->postJson("/api/v1/invitations/{$two->id}/suggest", ['starts_at' => $time->copy()->addHour()->toIso8601String()])->assertOk();
        $this->as($a)->postJson("/api/v1/invitations/{$two->id}/accept")->assertOk();
        $this->assertSame(2, Meetup::count());
    }

    public function test_the_invite_list_only_offers_people_who_can_be_invited(): void
    {
        $a = $this->person('Asha');
        [$asked, $declined, $meeting] = [$this->person('Asked'), $this->person('Declined'), $this->person('Meeting')];
        $this->person('Paused', profile: ['allow_invitations' => false]);
        $this->person('Free');
        $this->invite($a, $asked);
        [$no, $yes] = [$this->invite($a, $declined), $this->invite($a, $meeting)];
        $this->as($declined)->postJson("/api/v1/invitations/{$no->id}/decline")->assertOk();
        $this->as($meeting)->postJson("/api/v1/invitations/{$yes->id}/accept")->assertOk();

        $this->assertSame(['Free'], $this->as($a)->getJson('/api/v1/discover?invitable=1')->assertOk()->json('data.*.name'));
        $this->assertCount(5, $this->as($a)->getJson('/api/v1/discover')->json('data'));
        $this->as($a)->getJson("/api/v1/people/{$declined->public_id}")->assertJsonPath('data.accepts_invitations', false);
    }

    public function test_daily_limit(): void
    {
        $a = $this->person('Asha');
        $left = fn () => $this->as($a)->getJson('/api/v1/badges')->json('data.invites.left');
        $one = fn () => $this->as($a)->postJson('/api/v1/invitations', ['person_id' => $this->person('Somebody')->public_id, 'purpose' => 'friendship',
            'starts_at' => now()->addDays(2)->toIso8601String(), 'venue_id' => $this->spot()]);
        $this->assertSame(5, $left());
        for ($i = 0; $i < 5; $i++) {
            $id = $one()->assertCreated()->json('data.id');
        }
        $this->assertSame(0, $left());
        $one()->assertTooManyRequests()->assertJsonPath('code', 'daily_limit')->assertJsonPath('message', 'You can send 5 invitations a day. Please try again tomorrow.');

        // Taking one back does not make room for another.
        $this->as($a)->postJson("/api/v1/invitations/{$id}/withdraw")->assertOk();
        $one()->assertTooManyRequests();

        $this->travel(25)->hours();
        $this->assertSame(5, $left());
        $one()->assertCreated();
    }

    public function test_old_invitations_expire(): void
    {
        [$a, $b] = [$this->person('Asha'), $this->person('Bibek')];
        $invitation = $this->invite($a, $b);
        $this->travel(3)->days();
        // Closed for everyone, even before the scheduler has run.
        $this->as($b)->getJson("/api/v1/invitations/{$invitation->id}")->assertJsonPath('data.status', 'expired');
        $this->as($b)->postJson("/api/v1/invitations/{$invitation->id}/accept")->assertConflict();
        $this->assertSame(1, app(InvitationService::class)->expireOverdue());
    }

    public function test_reminders_are_sent_once_and_cancelling_tells_the_other_person(): void
    {
        [$a, $b] = [$this->person('Asha'), $this->person('Bibek')];
        $invitation = $this->invite($a, $b);
        $this->as($b)->postJson("/api/v1/invitations/{$invitation->id}/accept")->assertOk();
        $meetup = Meetup::sole();
        $service = app(MeetupService::class);

        $this->assertSame(0, $service->sendReminders());
        $this->travelTo($meetup->starts_at->copy()->subHours(20));
        $this->assertSame(2, $service->sendReminders());
        $this->assertSame(0, $service->sendReminders());
        $this->travelTo($meetup->starts_at->copy()->subHour());
        $this->assertSame(2, $service->sendReminders());
        $this->assertSame(0, $service->sendReminders());

        $this->as($a)->postJson("/api/v1/meetups/{$meetup->id}/cancel", ['reason' => 'Feeling ill'])->assertOk();
        $this->as($a)->postJson("/api/v1/meetups/{$meetup->id}/cancel")->assertConflict();
        $types = array_column($this->as($b)->getJson('/api/v1/notifications')->json('data'), 'type');
        $this->assertContains('meetup_cancelled', $types);
        $title = collect($this->as($b)->withHeader('Accept-Language', 'ne')->getJson('/api/v1/notifications')->json('data'))
            ->firstWhere('type', 'meetup_cancelled')['title'];
        $this->assertSame('भेट रद्द भयो', $title);
    }

    public function test_nobody_is_invited_again_and_again(): void
    {
        [$a, $b] = [$this->person('Asha'), $this->person('Bibek')];
        $again = fn () => $this->as($a)->postJson('/api/v1/invitations', ['person_id' => $b->public_id, 'purpose' => 'friendship',
            'starts_at' => now()->addDays(2)->toIso8601String(), 'venue_id' => $this->spot()]);

        $this->as($a)->postJson("/api/v1/invitations/{$this->invite($a, $b)->id}/withdraw")->assertOk();
        $second = $this->invite($a, $b);
        $this->travel(3)->days(); // no answer, and the scheduler has not run yet
        $this->assertFalse($second->fresh()->isOpen());
        $again()->assertUnprocessable()->assertJsonPath('code', 'asked_enough');
        $this->as($a)->getJson("/api/v1/people/{$b->public_id}")->assertJsonPath('data.accepts_invitations', false);
        $this->assertSame([], $this->as($a)->getJson('/api/v1/discover?invitable=1')->json('data'));
        $this->as($b)->getJson("/api/v1/people/{$a->public_id}")->assertJsonPath('data.accepts_invitations', true); // the other way is open

        $this->travel(8)->days();
        $invitation = $again()->assertCreated()->json('data.id');
        $this->as($b)->postJson("/api/v1/invitations/{$invitation}/accept")->assertOk();
        $again()->assertConflict()->assertJsonPath('code', 'already_meeting');
        $this->as($b)->postJson('/api/v1/invitations', ['person_id' => $a->public_id, 'purpose' => 'friendship',
            'starts_at' => now()->addDays(4)->toIso8601String(), 'venue_id' => $this->spot()])->assertJsonPath('code', 'already_meeting');
    }

    public function test_only_approved_people_can_be_met_even_with_an_older_invitation(): void
    {
        [$a, $b] = [$this->person('Asha'), $this->person('Bibek')];
        $invitation = $this->invite($a, $b);
        $a->forceFill(['verification' => 'rejected'])->save();
        $this->as($b)->postJson("/api/v1/invitations/{$invitation->id}/accept")->assertUnprocessable()->assertJsonPath('code', 'unavailable');
        $this->as($b)->postJson("/api/v1/invitations/{$invitation->id}/decline")->assertOk();
    }
}
