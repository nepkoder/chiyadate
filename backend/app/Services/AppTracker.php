<?php

namespace App\Services;

use App\Models\SupportMessage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Records when people use the app and which path they take through it. */
class AppTracker
{
    public function __construct(private readonly ActivityLogger $log) {}

    /** The random ID a phone uses while nobody is signed in on it. */
    public static function guest(Request $request): ?string
    {
        $id = (string) $request->header('X-Guest');

        return preg_match('/^[a-f0-9]{32}$/', $id) ? $id : null;
    }

    /** Short enough to recognise the same guest in a list. */
    public static function guestName(string $guest): string
    {
        return 'Guest '.strtoupper(substr($guest, 0, 6));
    }

    /** What someone looked at before signing in becomes part of their own path. */
    public function claim(string $guest, User $user): void
    {
        DB::table('app_events')->where('guest', $guest)->whereNull('user_id')->update(['user_id' => $user->id]);
        SupportMessage::query()->where('guest', $guest)->whereNull('user_id')->update(['user_id' => $user->id]);
    }

    public function visit(User $user): void
    {
        $now = CarbonImmutable::now(config('chiya.timezone'));
        DB::table('app_visits')->insertOrIgnore(['day' => $now->toDateString(), 'hour' => $now->hour, 'user_id' => $user->id]);
    }

    /**
     * Saved for the App flow page, and written to the daily log file.
     *
     * @param  User|string  $actor  an account, or the ID of a guest
     * @param  array<int, array{name: string, at: string, screen?: ?string, detail?: ?string}>  $events
     * @param  array<string, ?string>  $device
     */
    public function events(User|string $actor, string $session, array $events, array $device = []): void
    {
        $now = CarbonImmutable::now();
        $rows = [];
        foreach ($events as $event) {
            // A phone clock can be wrong, and offline events arrive late.
            $at = CarbonImmutable::parse($event['at'])->utc();
            $at = $at->isAfter($now) || $at->isBefore($now->subDays(7)) ? $now : $at;
            $rows[] = [
                'user_id' => $actor instanceof User ? $actor->id : null, 'guest' => is_string($actor) ? $actor : null, 'session' => $session, 'name' => $event['name'],
                'screen' => $event['screen'] ?? null, 'detail' => $event['detail'] ?? null,
                'happened_at' => $at->format('Y-m-d H:i:s.v'),
            ];
            $this->log->write('app.'.$event['name'], self::label($event['name'], $event['screen'] ?? null), $actor, array_filter([
                'about' => $event['detail'] ?? null, 'session' => $session, ...$device,
            ]), $at);
        }
        DB::table('app_events')->insert($rows);
    }

    public static function label(string $name, ?string $screen): string
    {
        $label = config('tracking.events')[$name] ?? $name;

        return $name === 'screen' ? $label.' '.(config('tracking.screens')[$screen] ?? $screen) : $label;
    }

    public function prune(): int
    {
        return DB::table('app_events')->where('happened_at', '<', now()->subDays(config('tracking.keep_days')))->delete();
    }
}
