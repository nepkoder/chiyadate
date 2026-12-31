<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Turns app events into paths: what people open first, where they go next and where they stop. */
class JourneyService
{
    /** Screens in order within each session, with the next one and how long it stayed open (10 minutes at most). */
    private const STEPS = "with steps as (
        select session, coalesce(user_id, guest) as person, name, screen, happened_at,
            row_number() over w as position, lead(screen) over w as next_screen,
            least(timestampdiff(second, happened_at, lead(happened_at) over w), 600) as seconds
        from app_events where name in ('screen', 'app_close') and happened_at >= ?
        window w as (partition by session order by happened_at, id)
    ) ";

    public function for(int $days): array
    {
        $from = CarbonImmutable::today(config('chiya.timezone'))->subDays($days - 1);
        $since = $from->utc()->format('Y-m-d H:i:s');
        $names = config('tracking.screens');
        $name = fn ($screen) => $names[$screen] ?? $screen;

        $summary = DB::selectOne(
            "select count(*) as sessions, count(distinct user_id) as people, count(distinct case when user_id is null then guest end) as guests, avg(screens) as screens, avg(seconds) as seconds from (
                select session, min(user_id) as user_id, min(guest) as guest, sum(name = 'screen') as screens, least(timestampdiff(second, min(happened_at), max(happened_at)), 7200) as seconds
                from app_events where happened_at >= ? group by session) s", [$since]);

        $screens = array_map(fn ($r) => ['name' => $name($r->screen), 'views' => (int) $r->views, 'people' => (int) $r->people, 'seconds' => (int) $r->seconds, 'exits' => (int) $r->exits], DB::select(
            self::STEPS."select screen, count(*) as views, count(distinct person) as people, avg(seconds) as seconds, sum(next_screen is null) as exits
             from steps where name = 'screen' group by screen order by views desc", [$since]));

        // The first five screens of every visit.
        $path = array_fill(1, 5, []);
        foreach (DB::select(self::STEPS."select position, screen, count(*) as total from steps where name = 'screen' and position <= 5 group by position, screen order by position, total desc", [$since]) as $r) {
            $path[$r->position][$name($r->screen)] = (int) $r->total;
        }

        $moves = collect(DB::select(self::STEPS."select screen, next_screen, count(*) as total from steps where name = 'screen' and next_screen is not null group by screen, next_screen order by total desc", [$since]))
            ->groupBy('screen')
            ->map(fn (Collection $rows, $screen) => ['name' => $name($screen), 'total' => $rows->sum('total'), 'next' => $rows->take(4)->mapWithKeys(fn ($r) => [$name($r->next_screen) => (int) $r->total])->all()])
            ->sortByDesc('total')->take(14)->values()->all();

        return [
            'summary' => $summary, 'screens' => $screens, 'path' => $path, 'moves' => $moves,
            'funnels' => ['Making an invitation' => $this->funnel('create', $from), 'Setting up a profile' => $this->funnel('setup', $from)],
            'actions' => DB::table('app_events')->where('happened_at', '>=', $since)->whereNotIn('name', ['screen', 'app_open', 'app_close', 'create_step', 'setup_step'])
                ->selectRaw('name, count(*) as total')->groupBy('name')->orderByDesc('total')->pluck('total', 'name')
                ->mapWithKeys(fn ($total, $event) => [AppTracker::label($event, null) => (int) $total])->all(),
        ];
    }

    /** @return array<string, int> how many visits reached each step */
    public function funnel(string $flow, CarbonImmutable $since): array
    {
        $reached = DB::table('app_events')->where('name', $flow.'_step')->where('happened_at', '>=', $since->utc())
            ->selectRaw('detail, count(distinct session) as total')->groupBy('detail')->pluck('total', 'detail');

        return collect(config("tracking.{$flow}_steps"))->mapWithKeys(fn ($label, $step) => [$label => (int) ($reached[$step] ?? 0)])->all();
    }

    /** Latest visits with every step in them, newest first. */
    public function sessions(int $limit, ?User $user = null): Collection
    {
        $sessions = DB::table('app_events')->when($user, fn ($q) => $q->where('user_id', $user->id), fn ($q) => $q->where('happened_at', '>=', now()->subDays(30)))
            ->selectRaw('session, min(user_id) as user_id, min(guest) as guest, min(happened_at) as started, max(happened_at) as ended')
            ->groupBy('session')->orderByDesc('started')->limit($limit)->get();
        $events = DB::table('app_events')->whereIn('session', $sessions->pluck('session'))->orderBy('happened_at')->orderBy('id')->limit(2000)->get()->groupBy('session');
        $people = $user ? collect([$user->id => $user]) : User::query()->withTrashed()->with('approvedPhoto')->findMany($sessions->pluck('user_id')->filter())->keyBy('id');

        return $sessions->map(fn ($s) => [
            'user' => $s->user_id === null ? null : $people[$s->user_id], // null for a guest who never signed in
            'guest' => $s->guest,
            'started' => CarbonImmutable::parse($s->started, 'UTC'),
            'seconds' => (int) CarbonImmutable::parse($s->started)->diffInSeconds($s->ended),
            'events' => $events[$s->session]->map(fn ($e) => [
                'name' => $e->name, 'at' => CarbonImmutable::parse($e->happened_at, 'UTC'), 'detail' => $e->detail,
                'label' => $e->name === 'screen' ? (config('tracking.screens')[$e->screen] ?? $e->screen) : AppTracker::label($e->name, null),
            ]),
        ]);
    }

    public static function time(int|float|null $seconds): string
    {
        $seconds = (int) $seconds;

        return $seconds < 60 ? "{$seconds} s" : intdiv($seconds, 60).' min'.($seconds < 600 && $seconds % 60 ? ' '.($seconds % 60).' s' : '');
    }
}
