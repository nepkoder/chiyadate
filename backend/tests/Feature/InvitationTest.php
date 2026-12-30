<?php

namespace Tests\Feature;

use App\Models\Meetup;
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
        $this->as($b)->getJson('/api/v1/badges')->assertJsonPath('data', ['notifications' => 1, 'invitations' => 1]);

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

    public function test_daily_limit(): void
    {
        config(['chiya.invitations.per_day' => 2]);
        $a = $this->person('Asha');
        $this->invite($a, $this->person('B'));
        $this->invite($a, $this->person('C'));
        $this->as($a)->postJson('/api/v1/invitations', ['person_id' => $this->person('D')->public_id, 'purpose' => 'friendship',
            'starts_at' => now()->addDay()->toIso8601String(), 'venue_id' => $this->spot()])->assertTooManyRequests()->assertJsonPath('code', 'daily_limit');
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
}
