<?php

namespace App\Console\Commands;

use App\Models\Meetup;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Signature('chiya:clear-demo {--force : Do not ask first}')]
#[Description('Remove demo people, places and their meetups. Admins, real people and app lists stay')]
class ClearDemo extends Command
{
    public function handle(): int
    {
        $people = User::query()->withTrashed()->where('email', 'like', '%'.DemoSeeder::EMAIL_DOMAIN)->with('photos')->get();
        $venues = Venue::query()->where('name', 'like', '%'.DemoSeeder::VENUE_MARK);

        $this->info("Found {$people->count()} demo people and {$venues->count()} demo places.");
        if (! $this->option('force') && ! $this->confirm('Remove them?')) {
            return self::FAILURE;
        }

        $files = [...$people->flatMap->photos->pluck('path'), ...(clone $venues)->whereNotNull('photo_path')->pluck('photo_path')];
        DB::transaction(function () use ($people, $venues) {
            $ids = $people->pluck('id');
            Meetup::query()->whereHas('participants', fn ($q) => $q->whereKey($ids))->delete();
            foreach ($people as $person) {
                $person->tokens()->delete();
                $person->notifications()->delete();
                $person->forceDelete(); // invitations, photos, reports and blocks follow
            }
            $venues->delete();
        });
        Storage::disk('public')->delete($files);
        $this->info('Demo data removed.');

        return self::SUCCESS;
    }
}
