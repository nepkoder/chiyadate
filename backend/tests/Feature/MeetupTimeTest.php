<?php

namespace Tests\Feature;

use App\Models\Meetup;
use App\Models\User;
use App\Services\MeetupService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** A new time for an accepted meetup: suggested by one, agreed by the other. */
class MeetupTimeTest extends TestCase
{
    private User $asha;

    private User $bibek;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2030-01-01 06:00', 'Asia/Kathmandu'));
        [$this->asha, $this->bibek] = [$this->person('Asha'), $this->person('Bibek')];
    }

    private function meet(User $a, User $b, string $at): Meetup
    {
        $invitation = $this->invite($a, $b, ['starts_at' => $at]);

        return Meetup::findOrFail($this->as($b)->postJson("/api/v1/invitations/{$invitation->id}/accept")->assertOk()->json('data.id'));
    }

    /** @return array<int, string> newest message of this person */
    private function latest(User $user): array
    {
        $rows = collect($this->as($user)->getJson('/api/v1/notifications')->json('data'))->whereNotIn('type', ['invitation_received', 'invitation_accepted']);

        return $rows->isEmpty() ? [] : [$rows->first()['type'], $rows->first()['body']];
    }

    public function test_the_time_changes_only_when_the_other_person_agrees(): void
    {
        $meetup = $this->meet($this->asha, $this->bibek, '2030-01-04T10:15:00Z');
        $meetup->update(['day_reminder_at' => now()]);
        $url = "/api/v1/meetups/{$meetup->id}/time";

        // Half an hour later: their own meetup must not count as "busy".
        $this->as($this->asha)->postJson($url, ['starts_at' => '2030-01-04T10:45:00Z'])->assertOk()
            ->assertJsonPath('data.starts_at', '2030-01-04T10:15:00Z')->assertJsonPath('data.new_time', ['starts_at' => '2030-01-04T10:45:00Z', 'by_me' => true]);
        $this->assertSame(['meetup_new_time', 'Asha would like to meet at another time: Fri, 4 Jan, 4:30 PM. Do you agree?'], $this->latest($this->bibek));
        $this->as($this->bibek)->getJson('/api/v1/badges')->assertJsonPath('data.meetups', 1);
        $this->as($this->asha)->getJson('/api/v1/badges')->assertJsonPath('data.meetups', 0);

        $agree = fn (User $user, string $at) => $this->as($user)->postJson("{$url}/agree", ['starts_at' => $at]);
        $agree($this->asha, '2030-01-04T10:45:00Z')->assertConflict()->assertJsonPath('code', 'not_your_turn');
        $agree($this->bibek, '2030-01-04T11:00:00Z')->assertConflict(); // not the time that is open now
        $agree($this->bibek, '2030-01-04T10:45:00Z')->assertOk()->assertJsonPath('data.starts_at', '2030-01-04T10:45:00Z')->assertJsonPath('data.new_time', null);
        $agree($this->bibek, '2030-01-04T10:45:00Z')->assertConflict();
        $this->assertSame(['meetup_time_agreed', 'Bibek agreed: Fri, 4 Jan, 4:30 PM, Patan Durbar cafe. See you there!'], $this->latest($this->asha));

        // Both are reminded again, for the new time.
        $this->travelTo($meetup->fresh()->starts_at->copy()->subHours(20));
        $this->assertSame(2, app(MeetupService::class)->sendReminders());
    }

    public function test_saying_no_keeps_the_time_and_tells_who_asked(): void
    {
        $meetup = $this->meet($this->asha, $this->bibek, '2030-01-04T10:15:00Z');
        $url = "/api/v1/meetups/{$meetup->id}/time";
        $this->as($this->asha)->postJson($url, ['starts_at' => '2030-01-05T10:15:00Z'])->assertOk();
        $this->as($this->bibek)->deleteJson($url)->assertOk()->assertJsonPath('data.new_time', null)->assertJsonPath('data.starts_at', '2030-01-04T10:15:00Z');
        $this->assertSame(['meetup_time_kept', "Bibek can't make the new time. It stays: Fri, 4 Jan, 4:00 PM, Patan Durbar cafe."], $this->latest($this->asha));
        $this->as($this->bibek)->deleteJson($url)->assertConflict();

        // Taking back your own suggestion is quiet; another time in return is an answer too.
        $this->as($this->asha)->postJson($url, ['starts_at' => '2030-01-06T10:15:00Z'])->assertOk();
        $count = $this->bibek->notifications()->count();
        $this->as($this->asha)->deleteJson($url)->assertOk();
        $this->assertSame($count, $this->bibek->notifications()->count());
        $this->as($this->asha)->postJson($url, ['starts_at' => '2030-01-06T10:15:00Z'])->assertOk();
        $this->as($this->bibek)->postJson($url, ['starts_at' => '2030-01-07T10:15:00Z'])->assertOk()->assertJsonPath('data.new_time.by_me', true);
        $this->as($this->asha)->postJson("{$url}/agree", ['starts_at' => '2030-01-07T10:15:00Z'])->assertOk()->assertJsonPath('data.starts_at', '2030-01-07T10:15:00Z');
    }

    public function test_a_new_time_must_be_possible_for_both(): void
    {
        $chandra = $this->person('Chandra');
        $meetup = $this->meet($this->asha, $this->bibek, '2030-01-04T10:15:00Z');
        $this->meet($this->bibek, $chandra, '2030-01-05T10:15:00Z');
        $url = "/api/v1/meetups/{$meetup->id}/time";

        $this->as($chandra)->postJson($url, ['starts_at' => '2030-01-06T10:15:00Z'])->assertNotFound();
        $this->as($this->asha)->postJson($url, ['starts_at' => now()->addMinutes(30)->toIso8601String()])->assertJsonValidationErrors('starts_at');
        $this->as($this->asha)->postJson($url, ['starts_at' => '2030-01-04T10:15:00Z'])->assertJsonPath('code', 'same_time');
        $this->as($this->bibek)->postJson($url, ['starts_at' => '2030-01-05T10:30:00Z'])->assertJsonPath('code', 'you_are_busy');
        $this->as($this->asha)->postJson($url, ['starts_at' => '2030-01-05T10:30:00Z'])->assertOk(); // she cannot know that he is busy
        $this->as($this->bibek)->postJson("{$url}/agree", ['starts_at' => '2030-01-05T10:30:00Z'])->assertJsonPath('code', 'you_are_busy');

        // Nobody agreed in time: the meetup simply takes place as planned.
        $this->travelTo($meetup->starts_at->copy()->addMinutes(10));
        $this->as($this->bibek)->getJson("/api/v1/meetups/{$meetup->id}")->assertJsonPath('data.new_time', null)->assertJsonPath('data.can_change_time', false);
        $this->as($this->bibek)->postJson("{$url}/agree", ['starts_at' => '2030-01-05T10:30:00Z'])->assertJsonPath('code', 'closed');
    }

    public function test_the_time_cannot_be_changed_for_ever(): void
    {
        $meetup = $this->meet($this->asha, $this->bibek, '2030-01-04T10:15:00Z');
        foreach (range(5, 11) as $i => $day) {
            $answer = $this->as($this->asha)->postJson("/api/v1/meetups/{$meetup->id}/time", ['starts_at' => sprintf('2030-01-%02dT10:15:00Z', $day)]);
            $i < 6 ? $answer->assertOk() : $answer->assertJsonPath('code', 'too_many_changes');
        }
        $this->as($this->bibek)->postJson("/api/v1/meetups/{$meetup->id}/cancel")->assertOk()->assertJsonPath('data.new_time', null);
    }
}
