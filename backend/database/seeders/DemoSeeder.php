<?php

namespace Database\Seeders;

use App\Enums\InvitationStatus;
use App\Enums\MeetupStatus;
use App\Models\Block;
use App\Models\Interest;
use App\Models\Invitation;
use App\Models\Meetup;
use App\Models\MeetupFeedback;
use App\Models\ProfilePhoto;
use App\Models\Report;
use App\Models\Tea;
use App\Models\User;
use App\Models\Venue;
use App\Notifications\AppNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Invented people and places for development only.
 * Remove all of it with: php artisan chiya:clear-demo
 */
class DemoSeeder extends Seeder
{
    /** Every demo account and place carries one of these marks. */
    public const EMAIL_DOMAIN = '@demo.chiyadate.test';

    public const VENUE_MARK = ' (demo)';

    // name, age, gender, tea, purposes, interests, bio
    private const PEOPLE = [
        ['Aarav Shrestha', 27, 'man', 'Masala Chiya', ['friendship', 'romantic', 'casual_guff', 'networking'], ['Music', 'Hiking', 'Technology', 'Food'], 'App developer. Weekends are for hills and long guff.'],
        ['Sanjana Rai', 25, 'woman', 'Elaichi Chiya', ['friendship', 'romantic', 'casual_guff'], ['Music', 'Hiking', 'Photography'], 'I take photos of old windows and strong tea.'],
        ['Prakriti Thapa', 28, 'woman', 'Lemon Honey Tea', ['romantic', 'casual_guff', 'shared_interests'], ['Books', 'Food', 'Travel', 'Music'], 'Slow reader, fast walker. Recommend me a novel.'],
        ['Rohan Maharjan', 29, 'man', 'Milk Chiya', ['friendship', 'casual_guff', 'shared_interests'], ['Football', 'Food', 'Technology'], 'Looking for a futsal team and a good samosa.'],
        ['Mingma Sherpa', 31, 'woman', 'Black Chiya', ['friendship', 'networking'], ['Hiking', 'Business', 'Yoga'], 'I run a small trekking company in Boudha.'],
        ['Kabita Gurung', 24, 'woman', 'Ginger Chiya', ['friendship', 'romantic'], ['Dance', 'Movies', 'Music'], 'Dance teacher. Will talk about films for hours.'],
        ['Bikash Tamang', 26, 'man', 'Milk Chiya', ['friendship', 'networking', 'casual_guff'], ['Photography', 'Travel', 'Technology'], 'Video editor who is new in Kathmandu.'],
        ['Anisha Karki', 27, 'woman', 'Green Tea', ['networking', 'friendship'], ['Technology', 'Business', 'Books'], 'Product designer. Happy to swap portfolios.'],
        ['Nima Lama', 30, 'other', 'Herbal Tea', ['friendship', 'casual_guff', 'shared_interests'], ['Art', 'Music', 'Volunteering'], 'Painter. I know the quiet corners of Thamel.'],
        ['Suman Adhikari', 33, 'man', 'Black Chiya', ['networking', 'shared_interests'], ['History', 'Photography', 'Books'], 'History teacher who gives free Bhaktapur walks.'],
        ['Rejina Bajracharya', 26, 'woman', 'Masala Chiya', ['romantic', 'friendship'], ['Cooking', 'Food', 'Art'], 'I make yomari and expect honest reviews.'],
        ['Dipesh Yadav', 28, 'man', 'Milk Chiya', ['friendship', 'casual_guff'], ['Cricket', 'Gaming', 'Movies'], 'Cricket on Saturday, chiya every day.'],
    ];

    private const VENUES = [
        ['Mangal Courtyard Chiya', 'Near Patan Durbar Square', 'A quiet brick courtyard with low stools and fresh masala chiya.', '07:00', '20:00'],
        ['Stupa View Tea House', 'Boudha main circle, second floor', 'Rooftop tables that look over the stupa.', '08:00', '21:00'],
        ['Bookleaf Cafe', 'Jhamsikhel Road', 'Shelves of used books, big shared tables.', '08:00', '21:00'],
        ['Newa Chiya Pasal', 'Close to Taumadhi Square, Bhaktapur', 'Milk chiya in clay cups and warm bara.', '06:00', '19:00'],
        ['Garden Cup', 'Lazimpat main road', 'Open garden seating, busy at lunch.', '09:00', '20:00'],
        ['Hilltop Chiya', 'Below Uma Maheshwar, Kirtipur', 'Wide view of the valley, best before sunset.', '07:00', '19:00'],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo data must not be added in production.');
        }
        if (User::query()->where('email', 'like', '%'.self::EMAIL_DOMAIN)->exists()) {
            $this->venuePhotos();
            $this->command?->info('Demo data is already there.');

            return;
        }

        DB::transaction(function () {
            $this->venues();
            $this->venuePhotos();
            $people = $this->people();
            $this->meetings($people);
            $this->history($people);
            $this->appVisits($people);
        });
    }

    private function venues(): void
    {
        foreach (self::VENUES as [$name, $address, $description, $opens, $closes]) {
            Venue::query()->create([
                'name' => $name.self::VENUE_MARK,
                'address' => $address, 'description' => $description, 'opens_at' => $opens, 'closes_at' => $closes,
                'map_url' => 'https://www.google.com/maps/search/?api=1&query='.urlencode($address.' Kathmandu'),
            ]);
        }
    }

    private function venuePhotos(): void
    {
        $files = array_combine(array_column(self::VENUES, 0), ['courtyard', 'stupa', 'bookleaf', 'newa', 'garden', 'hilltop']);
        foreach ($files as $name => $file) {
            $path = "venues/demo-$file.jpg";
            Storage::disk('public')->put($path, file_get_contents(__DIR__."/photos/venues/$file.jpg"));
            Venue::query()->where('name', $name.self::VENUE_MARK)->whereNull('photo_path')->update(['photo_path' => $path]);
        }
    }

    /** @return array<string, User> by first name */
    private function people(): array
    {
        $people = [];
        foreach (self::PEOPLE as $i => [$name, $age, $gender, $tea, $purposes, $interests, $bio]) {
            $first = strtok($name, ' ');
            $user = User::query()->create([
                'name' => $name,
                'email' => mb_strtolower($first).self::EMAIL_DOMAIN,
                'last_active_at' => now()->subMinutes(20 * $i + 3),
            ]);
            $waits = in_array($first, ['Dipesh', 'Suman'], true); // for the admin to look at
            $user->forceFill(['verification' => $waits ? 'review' : 'approved', 'verified_at' => $waits ? null : now(), 'created_at' => now()->subDays([58, 52, 47, 41, 36, 30, 25, 19, 13, 9, 5, 2][$i] ?? 1)])->save();
            $user->profile()->create([
                'birth_date' => now()->subYears($age)->subDays(40 + $i * 9)->toDateString(), 'gender' => $gender,
                'bio' => $bio, 'completed_at' => now(),
                'favourite_tea_id' => Tea::query()->where('name', $tea)->sole()->id,
            ]);
            $user->syncPurposes($purposes);
            $user->interests()->sync(Interest::query()->whereIn('name', $interests)->pluck('id'));

            // Drawn portraits, not photos of real people.
            $source = __DIR__.'/demo/'.mb_strtolower($first).'.jpg';
            if (is_file($source)) {
                $path = 'profiles/demo-'.mb_strtolower($first).'.jpg';
                Storage::disk('public')->put($path, file_get_contents($source));
                ProfilePhoto::query()->create(['user_id' => $user->id, 'path' => $path, 'status' => $waits ? 'pending' : 'approved', 'face_check' => $waits ? ['verdict' => 'review', 'reasons' => ['different_person'], 'scores' => ['same' => 0.36]] : null]);
            }
            $people[$first] = $user;
        }

        return $people;
    }

    /** @param array<string, User> $p */
    private function meetings(array $p): void
    {
        $at = fn (int $days, int $hour) => now(config('chiya.timezone'))->addDays($days)->setTime($hour, 0)->utc();
        $places = Venue::query()->where('name', 'like', '%'.self::VENUE_MARK)->orderBy('id')->get();

        // from, to, purpose, status, meeting day, hour, sent days ago, message
        $rows = [
            ['Sanjana', 'Aarav', 'friendship', 'pending', 2, 16, 0, 'Saw that you like hiking too. Chiya and trail stories?'],
            ['Mingma', 'Aarav', 'networking', 'pending', 3, 10, 1, 'I need advice on an app for my trekking company.'],
            ['Aarav', 'Prakriti', 'casual_guff', 'pending', 4, 15, 0, 'Which novel should I start with?'],
            ['Aarav', 'Anisha', 'networking', 'accepted', 1, 11, 2, 'Design meets code over green tea?'],
            ['Rohan', 'Aarav', 'casual_guff', 'accepted', 5, 17, 3, null],
            ['Aarav', 'Bikash', 'friendship', 'completed', -4, 16, 7, 'Welcome to Kathmandu!'],
            ['Nima', 'Aarav', 'friendship', 'completed', -9, 14, 12, null],
            ['Aarav', 'Rejina', 'friendship', 'declined', -1, 13, 5, null],
            ['Aarav', 'Kabita', 'friendship', 'cancelled', -2, 12, 6, null],
            ['Suman', 'Nima', 'shared_interests', 'accepted', 2, 9, 4, 'Let us sketch the old town.'],
            ['Dipesh', 'Rohan', 'casual_guff', 'expired', -3, 18, 10, null],
            ['Bikash', 'Sanjana', 'friendship', 'accepted', 3, 13, 1, 'Photo walk, then chiya?'],
        ];

        foreach ($rows as $i => [$from, $to, $purpose, $state, $day, $hour, $ago, $message]) {
            [$sender, $recipient] = [$p[$from], $p[$to]];
            $place = $places[$i % $places->count()];
            $met = in_array($state, ['accepted', 'completed', 'cancelled'], true);
            $sentAt = now()->subDays($ago)->subHours(2);

            $invitation = Invitation::query()->create([
                'sender_id' => $sender->id, 'recipient_id' => $recipient->id, 'purpose' => $purpose,
                'awaiting_user_id' => $state === 'pending' ? $recipient->id : null,
                'status' => $met ? InvitationStatus::Accepted : $state,
                'starts_at' => $at($day, $hour), 'expires_at' => $at($day, $hour),
                'venue_id' => $place->id, 'venue_name' => $place->name, 'message' => $message,
                'responded_at' => $state === 'pending' ? null : $sentAt->copy()->addHour(),
            ]);
            $invitation->forceFill(['created_at' => $sentAt])->save();
            $invitation->proposals()->create(['proposed_by' => $sender->id, 'starts_at' => $invitation->starts_at]);

            if ($met) {
                $meetup = Meetup::query()->create([
                    'invitation_id' => $invitation->id, 'purpose' => $purpose, 'starts_at' => $invitation->starts_at,
                    'venue_id' => $place->id, 'venue_name' => $place->name,
                    'status' => $state === 'accepted' ? MeetupStatus::Upcoming : $state,
                ] + ($state === 'cancelled' ? ['cancelled_by' => $recipient->id, 'cancelled_at' => now(), 'cancel_reason' => 'Something came up'] : []));
                $meetup->participants()->attach([$sender->id, $recipient->id]);
                if ($from === 'Nima') {
                    $meetup->feedback()->create(['user_id' => $recipient->id, 'rating' => 5, 'felt_safe' => true, 'note' => 'Great guff about art.']);
                }
            }
        }

        // Stored directly so that seeding never sends real push messages.
        foreach ([['invitation_received', 'Sanjana Rai', 'invitation', 1], ['invitation_received', 'Mingma Sherpa', 'invitation', 2], ['invitation_accepted', 'Anisha Karki', 'meetup', 1]] as $n => [$type, $name, $target, $nth]) {
            $model = $target === 'invitation' ? Invitation::class : Meetup::class;
            $p['Aarav']->notifications()->create([
                'id' => (string) str()->uuid(), 'type' => $type, 'created_at' => now()->subHours($n + 1),
                'data' => (new AppNotification($type, ['name' => $name], $target, $model::query()->orderBy('id')->skip($nth - 1)->value('id')))->toArray(),
            ]);
        }
        Report::query()->create(['reporter_id' => $p['Kabita']->id, 'reported_id' => $p['Dipesh']->id, 'reason' => 'fake_profile', 'details' => 'The photo looks like someone famous.']);
    }

    /** Older invitations between the other people, so the charts have something to show. */
    private function history(array $people): void
    {
        mt_srand(7); // the same history every time
        $places = Venue::query()->where('name', 'like', '%'.self::VENUE_MARK)->get();
        $people = array_values(array_diff_key($people, ['Aarav' => 1]));
        for ($ago = 56; $ago >= 4; $ago--) {
            $joined = array_values(array_filter($people, fn (User $u) => $u->created_at->lt(now()->subDays($ago + 1))));
            if (count($joined) < 2 || mt_rand(1, 100) > 78) {
                continue;
            }
            for ($n = mt_rand(1, 3); $n > 0; $n--) {
                [$a, $b] = array_rand($joined, 2);
                [$from, $to] = mt_rand(0, 1) ? [$joined[$a], $joined[$b]] : [$joined[$b], $joined[$a]];
                $place = $places[mt_rand(0, $places->count() - 1)];
                $state = ['accepted', 'accepted', 'accepted', 'accepted', 'declined', 'declined', 'expired', 'withdrawn'][mt_rand(0, 7)];
                $sent = now()->subDays($ago)->setTime(mt_rand(3, 14), mt_rand(0, 59));
                $meet = $sent->copy()->addDays(mt_rand(1, 3))->setTime(mt_rand(4, 12), 0);
                $purpose = ['friendship', 'casual_guff', 'networking', 'shared_interests', 'romantic'][mt_rand(0, 4)];
                $common = ['purpose' => $purpose, 'starts_at' => $meet, 'venue_id' => $place->id, 'venue_name' => $place->name];
                $invitation = Invitation::query()->create($common + [
                    'sender_id' => $from->id, 'recipient_id' => $to->id, 'status' => $state, 'expires_at' => $meet, 'responded_at' => $sent->copy()->addHours(3),
                ]);
                $invitation->forceFill(['created_at' => $sent])->save();
                $invitation->proposals()->create(['proposed_by' => $from->id, 'starts_at' => $meet]);
                if ($state !== 'accepted') {
                    continue;
                }
                $held = $meet->isPast() && mt_rand(1, 10) > 2;
                $meetup = Meetup::query()->create($common + ['invitation_id' => $invitation->id] + match (true) {
                    $held => ['status' => MeetupStatus::Completed],
                    $meet->isPast() => ['status' => MeetupStatus::Cancelled, 'cancelled_by' => $to->id, 'cancelled_at' => $meet->copy()->subHours(5), 'cancel_reason' => 'Could not make it'],
                    default => ['status' => MeetupStatus::Upcoming],
                });
                $meetup->forceFill(['created_at' => $sent->copy()->addHours(3)])->save();
                $meetup->participants()->attach([$from->id, $to->id]);
                if ($held && mt_rand(0, 1)) {
                    $unsafe = $ago < 12 && MeetupFeedback::query()->where('felt_safe', false)->doesntExist();
                    $meetup->feedback()->create($unsafe
                        ? ['user_id' => $from->id, 'rating' => 2, 'felt_safe' => false, 'note' => 'Kept asking for my home address.']
                        : ['user_id' => $from->id, 'rating' => mt_rand(3, 5), 'felt_safe' => true, 'note' => [null, 'Easy to talk to.', 'Good chiya, good guff.', 'Came a little late.'][mt_rand(0, 3)]])
                        ->forceFill(['created_at' => $meet->copy()->addHours(4)])->save();
                }
            }
        }
        Block::query()->create(['blocker_id' => $people[0]->id, 'blocked_id' => end($people)->id]);
        Block::query()->create(['blocker_id' => $people[5]->id, 'blocked_id' => end($people)->id]);
    }

    /** App visits: which screens people opened, in a believable order. */
    private function appVisits(array $people): void
    {
        $next = [
            'discover' => ['person', 'person', 'person', 'create', 'invitations', 'explore', 'profile', null],
            'person' => ['create', 'create', 'discover', 'discover', null], 'create' => ['invitations', 'discover', null],
            'invitations' => ['invitation', 'invitation', 'my_chiya', 'discover', null], 'invitation' => ['my_chiya', 'invitations', 'person', null],
            'my_chiya' => ['meetup', 'discover', 'explore', null], 'meetup' => ['my_chiya', null, null],
            'explore' => ['spots', 'teas', 'topics', 'profile', null], 'spots' => ['create', 'explore', null], 'teas' => ['explore', null], 'topics' => ['explore', null],
            'profile' => ['edit_profile', 'personality', 'settings', 'privacy', 'discover', null], 'edit_profile' => ['profile', null], 'personality' => ['profile', null],
            'settings' => ['profile', null], 'privacy' => ['safety', 'profile', null], 'safety' => ['profile', null], 'notifications' => ['invitation', 'meetup', null],
        ];
        $hours = [7, 7, 8, 8, 9, 12, 13, 16, 17, 17, 18, 18, 19, 20, 20, 21, 22];
        $zone = config('chiya.timezone');
        $today = CarbonImmutable::today($zone);
        [$events, $visits] = [[], []];

        foreach ($people as $user) {
            $keen = mt_rand(30, 75);
            $start = $user->created_at->toImmutable();
            foreach (array_keys(config('tracking.setup_steps')) as $n => $step) {
                $events[] = ['user_id' => $user->id, 'session' => 'setup-'.$user->id, 'name' => 'setup_step', 'screen' => 'setup', 'detail' => $step, 'happened_at' => $start->addSeconds($n * 35)->format('Y-m-d H:i:s.v')];
            }
            for ($ago = min(59, (int) $user->created_at->diffInDays(now())); $ago >= 0; $ago--) {
                $day = $today->subDays($ago);
                for ($visit = mt_rand(1, 100) <= $keen + ($day->isSaturday() ? 20 : 0) ? mt_rand(1, 2) : 0; $visit > 0; $visit--) {
                    $at = $day->setTime($hours[array_rand($hours)], mt_rand(0, 59), mt_rand(0, 59));
                    if ($at->isFuture()) {
                        continue;
                    }
                    $visits[$day->toDateString().$at->hour.$user->id] = ['day' => $day->toDateString(), 'hour' => $at->hour, 'user_id' => $user->id];
                    $session = (string) str()->uuid();
                    $add = function (string $name, ?string $screen = null, ?string $detail = null, int $max = 40) use (&$events, &$at, $user, $session) {
                        $events[] = ['user_id' => $user->id, 'session' => $session, 'name' => $name, 'screen' => $screen, 'detail' => $detail, 'happened_at' => $at->utc()->format('Y-m-d H:i:s.v')];
                        $at = $at->addSeconds(mt_rand(4, $max));
                    };
                    $add('app_open', max: 5);
                    $screen = ['discover', 'discover', 'discover', 'discover', 'notifications', 'invitations'][mt_rand(0, 5)];
                    for ($i = 0; $screen !== null && $i < 12; $i++) {
                        $add('screen', $screen, max: 70);
                        if ($screen === 'create') {
                            foreach (array_keys(config('tracking.create_steps')) as $step) {
                                $add('create_step', 'create', $step);
                                if (mt_rand(1, 100) > ['purpose' => 92, 'person' => 95, 'time' => 82, 'place' => 85, 'note' => 96, 'review' => 92, 'sent' => 100][$step]) {
                                    break;
                                }
                            }
                        } elseif (mt_rand(1, 6) === 1) {
                            match ($screen) {
                                'discover' => $add('filter', 'discover'), 'spots' => $add('map', 'spots'), 'topics' => $add('topic', 'topics'),
                                'settings' => $add('theme', 'settings'), 'edit_profile' => $add('photo', 'edit_profile'), default => null,
                            };
                        }
                        $screen = $next[$screen][array_rand($next[$screen])];
                    }
                    $add('app_close');
                }
            }
        }
        foreach (array_chunk($events, 500) as $rows) {
            DB::table('app_events')->insert($rows);
        }
        DB::table('app_visits')->insertOrIgnore(array_values($visits));
    }
}
