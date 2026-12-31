<?php

namespace Tests\Feature;

use App\Enums\Gender;
use App\Models\Interest;
use App\Models\Report;
use App\Models\User;
use Tests\TestCase;

class DiscoveryAndSafetyTest extends TestCase
{
    private function names(User $viewer, string $query = ''): array
    {
        return array_column($this->as($viewer)->getJson('/api/v1/discover'.$query)->assertOk()->json('data'), 'name');
    }

    public function test_people_only_see_each_other_when_both_are_open_to_it(): void
    {
        $me = $this->person('Me', Gender::Man, ['meet_men' => false, 'min_age' => 20, 'max_age' => 30], ['friendship', 'romantic']);
        $this->person('Match', Gender::Woman);
        $this->person('Man I do not look for', Gender::Man);
        $this->person('Woman who avoids men', Gender::Woman, ['meet_men' => false]);
        $this->person('Too old', Gender::Woman, ['birth_date' => now()->subYears(31)->toDateString()]);
        $this->person('Wants older people', Gender::Woman, ['min_age' => 40]);
        $this->person('Other purpose', Gender::Woman, [], ['networking']);
        $this->person('Hidden', Gender::Woman, ['is_discoverable' => false]);
        User::factory()->create(['name' => 'No profile']);

        $this->assertSame(['Match'], $this->names($me));
    }

    public function test_age_limits_include_the_whole_last_year(): void
    {
        $me = $this->person('Me', Gender::Man, ['min_age' => 25, 'max_age' => 30]);
        $this->person('Just 25', profile: ['birth_date' => now()->subYears(25)->toDateString()]);
        $this->person('Almost 25', profile: ['birth_date' => now()->subYears(25)->addDay()->toDateString()]);
        $this->person('Still 30', profile: ['birth_date' => now()->subYears(31)->addDay()->toDateString()]);
        $this->person('Just 31', profile: ['birth_date' => now()->subYears(31)->toDateString()]);

        $this->assertEqualsCanonicalizing(['Just 25', 'Still 30'], $this->names($me));
    }

    public function test_shared_interests_come_first_and_filters_work(): void
    {
        [$music, $food] = [Interest::create(['name' => 'Music']), Interest::create(['name' => 'Food'])];
        $me = $this->person('Me');
        $me->interests()->sync([$music->id, $food->id]);
        $this->person('None', purposes: ['networking']);
        $this->person('Both')->interests()->sync([$music->id, $food->id]);
        $this->person('One')->interests()->sync([$food->id]);

        $this->assertSame(['Both', 'One', 'None'], $this->names($me));
        $this->assertSame(['Both'], $this->names($me, "?interests[]={$music->id}"));
        $this->assertSame(['Both', 'One'], $this->names($me, '?purpose=romantic'));
    }

    public function test_private_details_are_never_shared(): void
    {
        [$me, $other] = [$this->person('Me'), $this->person('Other', profile: ['show_age' => false])];
        $json = $this->as($me)->getJson("/api/v1/people/{$other->public_id}")->assertOk()->assertJsonPath('data.age', null)->json('data');
        $this->assertSame([], array_intersect(['email', 'gender', 'birth_date', 'google_id'], array_keys($json)));
        $this->assertStringNotContainsString($other->email, json_encode($json));
    }

    public function test_blocking_hides_both_people_and_closes_everything_between_them(): void
    {
        [$a, $b] = [$this->person('Asha'), $this->person('Bibek')];
        $first = $this->invite($a, $b);
        $this->as($b)->postJson("/api/v1/invitations/{$first->id}/accept")->assertOk();

        $this->as($b)->postJson("/api/v1/people/{$a->public_id}/block")->assertOk();

        $this->assertSame([], $this->names($a));
        $this->assertSame([], $this->names($b));
        $this->as($a)->getJson("/api/v1/people/{$b->public_id}")->assertNotFound();
        $this->assertSame('cancelled', $first->meetup->fresh()->status->value);
        $this->as($a)->postJson('/api/v1/invitations', ['person_id' => $b->public_id, 'purpose' => 'friendship',
            'starts_at' => now()->addDay()->toIso8601String(), 'venue_id' => $this->spot()])->assertUnprocessable();

        // The old invitation still says who it was, so they can be reported, but shows nothing more to the blocked person.
        $b->profile->update(['bio' => 'A private bio']);
        $seen = $this->as($a)->getJson('/api/v1/invitations?box=sent')->assertOk()->json('data.0.person');
        $this->assertSame(['Bibek', null, null, false], [$seen['name'], $seen['bio'], $seen['photo_url'], $seen['accepts_invitations']]);
        $this->assertNull($this->as($a)->getJson("/api/v1/meetups/{$first->meetup->id}")->json('data.people.0.bio'));
        $this->as($a)->postJson("/api/v1/people/{$b->public_id}/report", ['reason' => 'felt_unsafe'])->assertCreated();

        $this->as($b)->deleteJson("/api/v1/people/{$a->public_id}/block")->assertOk();
        $this->assertSame(['Bibek'], $this->names($a));
    }

    public function test_reports_reach_the_team_without_duplicates(): void
    {
        [$a, $b] = [$this->person('Asha'), $this->person('Bibek')];
        $this->as($a)->postJson("/api/v1/people/{$b->public_id}/report", ['reason' => 'harassment'])->assertCreated();
        $this->as($a)->postJson("/api/v1/people/{$b->public_id}/report", ['reason' => 'fake_profile', 'details' => 'More'])->assertCreated();
        $this->assertSame('fake_profile', Report::sole()->reason->value);
        $this->as($a)->postJson("/api/v1/people/{$a->public_id}/report", ['reason' => 'other'])->assertUnprocessable();
    }

    public function test_blocking_closes_an_open_invitation_without_a_message(): void
    {
        [$a, $b] = [$this->person('Asha'), $this->person('Bibek')];
        $invitation = $this->invite($a, $b);
        $this->as($b)->postJson("/api/v1/people/{$a->public_id}/block")->assertOk();
        $this->assertSame('withdrawn', $invitation->fresh()->status->value);
        $this->assertSame(0, $a->notifications()->count());
        foreach (['accept', 'suggest'] as $answer) {
            $this->as($b)->postJson("/api/v1/invitations/{$invitation->id}/{$answer}", ['starts_at' => now()->addDays(3)->toIso8601String()])->assertConflict();
        }
    }
}
