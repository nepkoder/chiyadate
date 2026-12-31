<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use SplFileObject;

/**
 * One file per day, one JSON object per line:
 * storage/logs/activity/activity-YYYY-MM-DD.log (Nepal time)
 *
 * Request bodies, tokens and messages are never written here.
 */
class ActivityLogger
{
    /**
     * The actor is an account, the ID of a guest's phone, or null when nobody is known.
     *
     * @param  array<string, mixed>  $details
     */
    public function write(string $action, string $label, User|Admin|string|null $actor, array $details = [], ?CarbonImmutable $at = null): void
    {
        // An event from the app keeps its own time, as long as it belongs in today's file.
        $now = $this->now();
        $at = $at?->setTimezone($now->timezone);
        $now = $at?->isSameDay($now) ? $at : $now;
        $line = json_encode([
            'time' => $now->format('Y-m-d H:i:s'),
            'actor' => $actor instanceof Admin ? 'admin' : ($actor instanceof User ? 'user' : 'guest'),
            'id' => $actor instanceof User ? $actor->public_id : ($actor instanceof Admin ? $actor->id : $actor),
            'name' => is_string($actor) ? AppTracker::guestName($actor) : $actor?->name,
            'action' => $action,
            'label' => $label,
        ] + $details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

        $file = $this->path($now->toDateString());
        File::ensureDirectoryExists(dirname($file));
        // Logging must never break a request.
        @file_put_contents($file, $line.PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    /**
     * Newest first. Streams the file, so memory use stays small on busy days.
     *
     * @param  array{search?: ?string, action?: ?string, actor?: ?string, failed?: bool}  $filters
     * @return array{entries: array<int, array<string, mixed>>, total: int}
     */
    public function read(string $date, array $filters = [], int $page = 1, int $perPage = 50): array
    {
        $file = $this->path($date);
        if (! is_file($file)) {
            return ['entries' => [], 'total' => 0];
        }

        $keep = $page * $perPage;
        $window = [];
        $total = 0;

        foreach ($this->lines($file) as $entry) {
            if (! $this->matches($entry, $filters)) {
                continue;
            }
            $total++;
            $window[] = $entry;
            if (count($window) > $keep * 2) {
                $window = array_slice($window, -$keep);
            }
        }

        $newestFirst = array_reverse(array_slice($window, -$keep));

        return ['entries' => array_slice($newestFirst, ($page - 1) * $perPage, $perPage), 'total' => $total];
    }

    /** @return array<int, string> dates that have a file, newest first */
    public function dates(): array
    {
        $files = glob(config('chiya.activity.path').'/activity-*.log') ?: [];
        rsort($files);

        return array_map(fn ($f) => substr(basename($f, '.log'), strlen('activity-')), $files);
    }

    public function path(string $date): string
    {
        abort_unless((bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date), 404);

        return config('chiya.activity.path')."/activity-{$date}.log";
    }

    public function today(): string
    {
        return $this->now()->toDateString();
    }

    public function prune(): int
    {
        $oldest = $this->now()->subDays(config('chiya.activity.keep_days'))->toDateString();
        $old = array_filter($this->dates(), fn ($date) => $date < $oldest);
        array_map(fn ($date) => File::delete($this->path($date)), $old);

        return count($old);
    }

    private function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('chiya.timezone'));
    }

    /** @return iterable<array<string, mixed>> */
    private function lines(string $file): iterable
    {
        $handle = new SplFileObject($file);
        while (! $handle->eof()) {
            $entry = json_decode(trim((string) $handle->fgets()), true);
            if (is_array($entry)) {
                yield $entry;
            }
        }
    }

    private function matches(array $entry, array $filters): bool
    {
        if (! empty($filters['failed']) && ($entry['status'] ?? 200) < 400) {
            return false;
        }
        if (! empty($filters['actor']) && ($entry['actor'] ?? null) !== $filters['actor']) {
            return false;
        }
        if (! empty($filters['action']) && ($entry['action'] ?? null) !== $filters['action']) {
            return false;
        }
        if (! empty($filters['search'])) {
            $haystack = implode(' ', array_filter([
                $entry['name'] ?? null, $entry['id'] ?? null, $entry['label'] ?? null, $entry['about'] ?? null, $entry['ip'] ?? null,
            ]));

            return mb_stripos($haystack, $filters['search']) !== false;
        }

        return true;
    }
}
