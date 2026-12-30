<?php

namespace App\Services;

use App\Enums\Gender;
use App\Enums\Purpose;
use App\Models\Block;
use App\Models\Invitation;
use App\Models\Meetup;
use App\Models\Profile;
use App\Models\User;
use App\Models\UserPurpose;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Dashboard figures for the last 7, 30 or 90 days. Days are Nepal days. */
class InsightsService
{
    public const PERIODS = [7, 30, 90];

    private const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    private CarbonImmutable $today;

    private CarbonImmutable $start;

    private int $days;

    public function __construct(private readonly JourneyService $journeys) {}

    public function for(int $days): array
    {
        $this->during($days);
        $active = $this->activePeople();

        return [
            'days' => $this->days,
            'labels' => array_map(fn (int $i) => $this->start->addDays($i)->format('j M'), range(0, $this->days - 1)),
            'active' => $active,
            'tiles' => $this->tiles($active['daily']),
            'answers' => $this->answers(),
            'purposes' => UserPurpose::query()->toBase()->selectRaw('purpose, count(*) as total')->groupBy('purpose')->orderByDesc('total')
                ->pluck('total', 'purpose')->mapWithKeys(fn ($total, $purpose) => [Purpose::from($purpose)->label() => (int) $total])->all(),
            'highlights' => $this->highlights(),
        ];
    }

    /** @return array<int, array<int, int>> weekday (0 = Sunday) => hour => visits */
    public function busyHours(int $days): array
    {
        $this->during($days);
        $grid = array_fill(0, 7, array_fill(0, 24, 0));
        $rows = DB::table('app_visits')->where('day', '>=', $this->start->toDateString())
            ->selectRaw('dayofweek(day) - 1 as weekday, hour, count(*) as total')->groupBy('weekday', 'hour')->get();
        foreach ($rows as $row) {
            $grid[$row->weekday][$row->hour] = (int) $row->total;
        }

        return $grid;
    }

    /**
     * Of the people who joined in a week, how many used the app again 1, 2, 3 ... weeks later.
     *
     * @return array<int, array{week: CarbonImmutable, joined: int, back: array<int, int>}>
     */
    public function comeBack(int $weeks = 8): array
    {
        $this->during(30);
        $minutes = (int) ($this->today->getOffset() / 60);
        $first = $this->today->startOfWeek(CarbonImmutable::SUNDAY)->subWeeks($weeks - 1);
        $rows = DB::select(
            "select floor(datediff(joined, ?) / 7) as cohort, floor(datediff(v.day, joined) / 7) as later, count(distinct u.id) as total
             from (select id, date(date_add(created_at, interval {$minutes} minute)) as joined from users) u left join app_visits v on v.user_id = u.id and v.day >= joined
             where joined >= ? group by cohort, later", [$first->toDateString(), $first->toDateString()]);
        $joined = DB::select(
            "select floor(datediff(date(date_add(created_at, interval {$minutes} minute)), ?) / 7) as cohort, count(*) as total from users where created_at >= ? group by cohort", [$first->toDateString(), $first->utc()]);
        $table = [];
        foreach ($joined as $row) {
            $table[$row->cohort] = ['week' => $first->addWeeks((int) $row->cohort), 'joined' => (int) $row->total, 'back' => []];
        }
        foreach ($rows as $row) {
            if ($row->later > 0 && isset($table[$row->cohort])) {
                $table[$row->cohort]['back'][(int) $row->later] = (int) $row->total;
            }
        }
        krsort($table);

        return $table;
    }

    private function during(int $days): void
    {
        $this->days = in_array($days, self::PERIODS, true) ? $days : 30;
        $this->today = CarbonImmutable::today(config('chiya.timezone'));
        $this->start = $this->today->subDays($this->days - 1);
    }

    /** @param array<int, int> $daily */
    private function tiles(array $daily): array
    {
        $completed = fn () => Meetup::query()->where('status', 'completed');
        $rate = $this->yesRate(Invitation::query()->where('created_at', '>=', $this->start->utc()));
        $upcoming = Meetup::query()->where('status', 'upcoming')->where('starts_at', '>=', now())->count();
        $before = "the {$this->days} days before";

        return [
            $this->tile('Active today', $this->visitors(0, 0), $this->visitors(1, 1), 'yesterday', 'activity', $daily,
                number_format($this->visitors(6, 0)).' this week, '.number_format($this->visitors(29, 0)).' in 30 days'),
            $this->tile('New people', ...[...$this->twoPeriods(User::query()->withTrashed()), $before, 'user-plus', $this->perDay(User::query()->withTrashed()),
                number_format(User::query()->count()).' accounts in total']),
            $this->tile('Invitations sent', ...[...$this->twoPeriods(Invitation::query()), $before, 'mail', $this->perDay(Invitation::query()),
                $rate === null ? 'No answers yet' : "{$rate}% answered yes"]),
            $this->tile('Meetups held', ...[...$this->twoPeriods($completed(), 'starts_at'), $before, 'coffee', $this->perDay($completed(), 'starts_at'),
                "{$upcoming} coming up"]),
        ];
    }

    /** @param array<int, int> $trend */
    private function tile(string $name, int $now, int $before, string $against, string $icon, array $trend, string $note): array
    {
        // About 15 points are enough for a small line.
        $trend = array_map(array_sum(...), array_chunk($trend, (int) ceil(count($trend) / 15)));

        return compact('name', 'icon', 'against', 'trend', 'note') + [
            'value' => number_format($now),
            'change' => $before > 0 ? (int) round(($now - $before) / $before * 100) : null,
        ];
    }

    private function visitors(int $from, int $to): int
    {
        return DB::table('app_visits')
            ->whereBetween('day', [$this->today->subDays($from)->toDateString(), $this->today->subDays($to)->toDateString()])
            ->distinct()->count('user_id');
    }

    /** @return array{0: int, 1: int} this period and the one before it */
    private function twoPeriods(Builder $query, string $column = 'created_at'): array
    {
        return [
            (clone $query)->where($column, '>=', $this->start->utc())->where($column, '<', $this->today->addDay()->utc())->count(),
            (clone $query)->where($column, '>=', $this->start->subDays($this->days)->utc())->where($column, '<', $this->start->utc())->count(),
        ];
    }

    /** @return array<int, int> */
    private function perDay(Builder $query, string $column = 'created_at'): array
    {
        $minutes = (int) ($this->today->getOffset() / 60);
        $totals = $query->where($column, '>=', $this->start->utc())
            ->selectRaw("date(date_add({$column}, interval {$minutes} minute)) as day, count(*) as total")
            ->groupBy('day')->toBase()->pluck('total', 'day');

        return array_map(fn (int $i) => (int) ($totals[$this->start->addDays($i)->toDateString()] ?? 0), range(0, $this->days - 1));
    }

    /** @return array{daily: array<int, int>, weekly: array<int, int>} weekly = different people in the 7 days up to that day */
    private function activePeople(): array
    {
        $rows = collect(DB::select(
            'with recursive days as (select cast(? as date) as day union all select day + interval 1 day from days where day < ?)
             select days.day, count(distinct if(v.day = days.day, v.user_id, null)) as daily, count(distinct v.user_id) as weekly
             from days left join app_visits v on v.day between days.day - interval 6 day and days.day
             group by days.day order by days.day',
            [$this->start->toDateString(), $this->today->toDateString()],
        ));

        return ['daily' => $rows->pluck('daily')->map(fn ($n) => (int) $n)->all(), 'weekly' => $rows->pluck('weekly')->map(fn ($n) => (int) $n)->all()];
    }

    /** @return array<string, int> */
    private function answers(): array
    {
        $totals = Invitation::query()->toBase()->where('created_at', '>=', $this->start->utc())
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(['accepted' => 'Accepted', 'pending' => 'Waiting', 'declined' => 'Declined', 'expired' => 'Expired', 'withdrawn' => 'Withdrawn'])
            ->mapWithKeys(fn ($label, $status) => [$label => (int) ($totals[$status] ?? 0)])->all();
    }

    private function yesRate(Builder $invitations): ?int
    {
        $answers = $invitations->toBase()->whereIn('status', ['accepted', 'declined'])->selectRaw("count(*) as total, sum(status = 'accepted') as yes")->first();

        return $answers->total ? (int) round($answers->yes / $answers->total * 100) : null;
    }

    /**
     * What the numbers say, in words. Only findings with enough behind them are shown.
     *
     * @return array<int, array{icon: string, title: string, detail: string, link: ?string}>
     */
    private function highlights(): array
    {
        $found = [];

        [$week, $before] = [$this->visitors(6, 0), $this->visitors(13, 7)];
        if ($before) {
            $change = $week - $before;
            $found[] = [
                'icon' => $change >= 0 ? 'trending-up' : 'trending-down',
                'title' => match (true) {
                    $change > 0 => 'More people came back this week', $change < 0 => 'Fewer people came back this week', default => 'As many people came back as last week'
                },
                'detail' => "{$week} active in the last 7 days, {$before} in the 7 days before.", 'link' => null,
            ];
        }

        $hours = $this->busyHours($this->days);
        $peak = max(array_map(max(...), $hours));
        if ($peak > 1) {
            $day = array_key_first(array_filter($hours, fn ($row) => max($row) === $peak));
            $hour = array_search($peak, $hours[$day], true);
            $found[] = ['icon' => 'clock', 'title' => 'Busiest on '.self::WEEKDAYS[$day].' around '.date('g a', $hour * 3600), 'detail' => 'A good moment to send a notification.', 'link' => route('admin.push.create')];
        }

        $steps = $this->journeys->funnel('create', $this->start);
        $names = array_keys($steps);
        $worst = null;
        foreach (array_slice($names, 1) as $i => $name) {
            $previous = $steps[$names[$i]];
            $lost = $previous ? 1 - $steps[$name] / $previous : 0;
            if ($previous >= 5 && $lost > ($worst['lost'] ?? 0)) {
                $worst = ['lost' => $lost, 'at' => $names[$i]];
            }
        }
        if ($worst) {
            $found[] = ['icon' => 'route', 'title' => round($worst['lost'] * 100)."% stop at \"{$worst['at']}\" when inviting", 'detail' => 'The step where most invitations are given up.', 'link' => route('admin.journeys', ['days' => $this->days])];
        }

        $genders = Profile::query()->toBase()->where('is_discoverable', true)->selectRaw('gender, count(*) as total')->groupBy('gender')->pluck('total', 'gender');
        [$women, $men] = [(int) ($genders[Gender::Woman->value] ?? 0), (int) ($genders[Gender::Man->value] ?? 0)];
        if ($women && $men) {
            $found[] = ['icon' => 'users', 'title' => round($women / $men * 10).' women for every 10 men', 'detail' => "{$women} women and {$men} men can be found in Discover.", 'link' => route('admin.users.index')];
        }

        $quiet = User::query()->where('status', 'active')->where('created_at', '<', now()->subWeek())->doesntHave('sentInvitations')->doesntHave('receivedInvitations')->count();
        if ($quiet) {
            $found[] = ['icon' => 'mail', 'title' => $quiet.($quiet === 1 ? ' person has' : ' people have').' no invitation yet', 'detail' => 'They joined over a week ago. A friendly nudge may help.', 'link' => route('admin.push.create')];
        }

        $best = Invitation::query()->toBase()->where('created_at', '>=', $this->start->utc())->whereIn('status', ['accepted', 'declined'])
            ->selectRaw("purpose, avg(status = 'accepted') as rate, count(*) as total")->groupBy('purpose')->having('total', '>=', 3)->orderByDesc('rate')->orderByDesc('total')->first();
        if ($best) {
            $found[] = ['icon' => 'thumbs-up', 'title' => Purpose::from($best->purpose)->label().' gets a yes most often', 'detail' => round($best->rate * 100)."% of {$best->total} answered invitations.", 'link' => null];
        }

        $spot = Meetup::query()->toBase()->whereNot('status', 'cancelled')->where('starts_at', '>=', $this->start->utc())
            ->selectRaw('venue_name, count(*) as total')->groupBy('venue_name')->orderByDesc('total')->first();
        if ($spot && $spot->total > 1) {
            $found[] = ['icon' => 'map-pin', 'title' => $spot->venue_name.' is the favourite place', 'detail' => "{$spot->total} meetups in this period.", 'link' => route('admin.venues.index')];
        }

        $blocked = Block::query()->toBase()->selectRaw('blocked_id, count(*) as total')->groupBy('blocked_id')->having('total', '>', 1)->orderByDesc('total')->first();
        if ($blocked && $person = User::query()->find($blocked->blocked_id)) {
            array_unshift($found, ['icon' => 'shield-alert', 'title' => "{$person->name} was blocked by {$blocked->total} people", 'detail' => 'Worth a look at their profile.', 'link' => route('admin.blocks.index', ['show' => 'repeated'])]);
        }

        return $found;
    }
}
