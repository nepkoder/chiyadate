<?php

namespace App\Services;

use App\Enums\Gender;
use App\Enums\MeetupStatus;
use App\Enums\UserStatus;
use App\Enums\Verification;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Who can see whom. The rule is always mutual: both people must be open to
 * meeting each other (gender, age) and share at least one purpose.
 */
class DiscoveryService
{
    public const RELATIONS = ['profile.favouriteTea', 'purposeRows', 'interests', 'approvedPhoto'];

    /** @param array<string, mixed> $filters */
    public function people(User $viewer, array $filters, int $perPage = 12): Paginator
    {
        $sharedInterests = DB::table('interest_user as theirs')
            ->join('interest_user as mine', fn ($join) => $join
                ->on('mine.interest_id', '=', 'theirs.interest_id')
                ->where('mine.user_id', $viewer->id))
            ->whereColumn('theirs.user_id', 'users.id')
            ->selectRaw('count(*)');

        $people = $this->compatible($viewer, $filters['purpose'] ?? null)
            ->when($filters['gender'] ?? null, fn (Builder $q, $gender) => $q->where('profiles.gender', $gender))
            ->when($filters['min_age'] ?? null, fn (Builder $q, $age) => $q->where('profiles.birth_date', '<=', $this->bornBefore($age)))
            ->when($filters['max_age'] ?? null, fn (Builder $q, $age) => $q->where('profiles.birth_date', '>', $this->bornAfter($age)))
            ->when($filters['interests'] ?? null, fn (Builder $q, $ids) => $q
                ->whereHas('interests', fn ($i) => $i->whereIn('interests.id', $ids)))
            ->when($filters['invitable'] ?? false, fn (Builder $q) => $this->invitable($q, $viewer))
            ->select('users.*')
            ->selectSub($sharedInterests, 'shared_count')
            ->with(self::RELATIONS)
            ->orderByDesc('shared_count')
            ->orderByDesc('users.last_active_at')
            ->orderByDesc('users.id')
            ->simplePaginate($perPage);

        $this->attachStates($viewer, $people->getCollection());

        return $people;
    }

    /**
     * Without an account there is nothing to match on: everyone who allows it, latest first.
     *
     * @param  array<string, mixed>  $filters
     */
    public function forGuests(array $filters, int $perPage = 12): Paginator
    {
        return $this->visibleToGuests()
            ->when($filters['purpose'] ?? null, fn (Builder $q, $purpose) => $q
                ->whereHas('purposeRows', fn ($p) => $p->where('purpose', $purpose)))
            ->when($filters['interests'] ?? null, fn (Builder $q, $ids) => $q
                ->whereHas('interests', fn ($i) => $i->whereIn('interests.id', $ids)))
            ->select('users.*')
            ->with(self::RELATIONS)
            ->orderByDesc('users.last_active_at')
            ->orderByDesc('users.id')
            ->simplePaginate($perPage);
    }

    public function guestsCanView(User $person): bool
    {
        return $this->visibleToGuests()->where('users.id', $person->id)->exists();
    }

    public function canMeet(User $viewer, User $other): bool
    {
        return $this->compatible($viewer)->where('users.id', $other->id)->exists();
    }

    /** People with an invitation or meetup in common can always open each other's profile. */
    public function canView(User $viewer, User $other): bool
    {
        if ($viewer->is($other)) {
            return true;
        }
        if (! $other->isActive() || ! $other->hasCompletedProfile() || $viewer->hasBlockWith($other)) {
            return false;
        }

        return Invitation::query()->between($viewer->id, $other->id)->exists() || ($viewer->isVerified() && $this->canMeet($viewer, $other));
    }

    /**
     * Adds `connection` to each person: none, sent, received or meetup.
     *
     * @param  Collection<int, User>  $people
     */
    public function attachStates(User $viewer, Collection $people): void
    {
        $ids = $people->pluck('id');

        $open = Invitation::query()->open()
            ->where(fn ($q) => $q
                ->where(fn ($w) => $w->where('sender_id', $viewer->id)->whereIn('recipient_id', $ids))
                ->orWhere(fn ($w) => $w->where('recipient_id', $viewer->id)->whereIn('sender_id', $ids)))
            ->get()
            ->keyBy(fn (Invitation $i) => $i->sender_id === $viewer->id ? $i->recipient_id : $i->sender_id);

        $meeting = DB::table('meetup_user as theirs')
            ->join('meetup_user as mine', fn ($j) => $j->on('mine.meetup_id', '=', 'theirs.meetup_id')->where('mine.user_id', $viewer->id))
            ->join('meetups', 'meetups.id', '=', 'theirs.meetup_id')
            ->where('meetups.status', MeetupStatus::Upcoming)
            ->whereIn('theirs.user_id', $ids)
            ->pluck('theirs.user_id')->flip();

        $declined = Invitation::query()->recentlyDeclined($viewer->id)->whereIn('recipient_id', $ids)->pluck('recipient_id')->flip();

        foreach ($people as $person) {
            $person->setAttribute('declined_recently', $declined->has($person->id));
            $invitation = $open->get($person->id);
            $person->setAttribute('connection', match (true) {
                $meeting->has($person->id) => 'meetup',
                $invitation === null => 'none',
                $invitation->sender_id === $viewer->id => 'sent',
                default => 'received',
            });
        }
    }

    /** Only people an invitation can be sent to right now. */
    private function invitable(Builder $people, User $viewer): void
    {
        $people->where('profiles.allow_invitations', true)
            ->whereNotIn('users.id', Invitation::query()->open()->where('sender_id', $viewer->id)->select('recipient_id'))
            ->whereNotIn('users.id', Invitation::query()->open()->where('recipient_id', $viewer->id)->select('sender_id'))
            ->whereNotIn('users.id', Invitation::query()->recentlyDeclined($viewer->id)->select('recipient_id'))
            ->whereNotIn('users.id', DB::table('meetup_user as theirs')
                ->join('meetup_user as mine', fn ($j) => $j->on('mine.meetup_id', '=', 'theirs.meetup_id')->where('mine.user_id', $viewer->id))
                ->join('meetups', 'meetups.id', '=', 'theirs.meetup_id')
                ->where('meetups.status', MeetupStatus::Upcoming)
                ->select('theirs.user_id'));
    }

    /** Everyone with a finished profile and a checked photo who wants to be found. */
    private function discoverable(): Builder
    {
        return User::query()
            ->join('profiles', 'profiles.user_id', '=', 'users.id')
            ->where('users.status', UserStatus::Active)
            ->where('users.verification', Verification::Approved)
            ->whereNotNull('profiles.completed_at')
            ->where('profiles.is_discoverable', true);
    }

    private function visibleToGuests(): Builder
    {
        return $this->discoverable()->where('profiles.show_to_guests', true);
    }

    private function compatible(User $viewer, ?string $purpose = null): Builder
    {
        $me = $viewer->profile;
        $purposes = $purpose ? [$purpose] : $viewer->purposes()->map->value->all();

        return $this->discoverable()
            ->where('users.id', '!=', $viewer->id)
            // I am open to them...
            ->whereIn('profiles.gender', $me->acceptedGenders())
            ->where('profiles.birth_date', '<=', $this->bornBefore($me->min_age))
            ->where('profiles.birth_date', '>', $this->bornAfter($me->max_age))
            // ...and they are open to me.
            ->where('profiles.'.$me->gender->preferenceColumn(), true)
            ->where('profiles.min_age', '<=', $me->age())
            ->where('profiles.max_age', '>=', $me->age())
            ->whereHas('purposeRows', fn ($q) => $q->whereIn('purpose', $purposes))
            ->whereNotExists(fn ($q) => $q->from('blocks')->where(fn ($b) => $b
                ->where(fn ($w) => $w->where('blocker_id', $viewer->id)->whereColumn('blocked_id', 'users.id'))
                ->orWhere(fn ($w) => $w->where('blocked_id', $viewer->id)->whereColumn('blocker_id', 'users.id'))));
    }

    /** Latest birth date of someone who is at least $age today. */
    private function bornBefore(int $age): string
    {
        return Carbon::today()->subYears($age)->toDateString();
    }

    /** Someone who is at most $age today was born after this date. */
    private function bornAfter(int $age): string
    {
        return Carbon::today()->subYears($age + 1)->toDateString();
    }
}
