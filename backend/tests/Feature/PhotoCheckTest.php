<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ProfilePhoto;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** From a new photo to a profile that others can see. The photo check service is played by fakes. */
class PhotoCheckTest extends TestCase
{
    private User $asha;

    private User $bibek;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        config(['chiya.photo_check' => ['url' => 'http://checker', 'key' => 'secret']]);
        [$this->asha, $this->bibek] = [$this->person('Asha'), $this->person('Bibek')];
        $this->asha->forceFill(['verification' => 'none', 'verified_at' => null])->save();
    }

    public function test_a_clear_photo_and_a_matching_face_are_approved_at_once(): void
    {
        $this->service(scan: ['ok'], faces: ['ok']);
        $this->assertHidden();

        $this->upload()->assertOk()->assertJsonPath('data.verification', ['status' => 'none', 'next' => 'face']);
        $this->assertHidden();
        $this->as($this->asha)->getJson('/api/v1/discover')->assertForbidden()->assertJsonPath('code', 'not_verified');

        $this->scanFace()->assertOk()->assertJsonPath('data.verification', ['status' => 'approved', 'next' => null])->assertJsonPath('data.photo.status', 'approved');
        $this->as($this->bibek)->getJson("/api/v1/people/{$this->asha->public_id}")->assertOk()->assertJsonPath('data.photo_url', ProfilePhoto::sole()->url());
        $this->as($this->asha)->getJson('/api/v1/discover')->assertOk();
        $this->assertSame([], Storage::disk('local')->allFiles()); // the live pictures are gone

        Http::assertSent(fn ($r) => $r->url() === 'http://checker/v1/scan' && $r->hasHeader('X-Api-Key', 'secret'));
    }

    public function test_refused_photos_are_never_saved(): void
    {
        $this->service(scan: ['refuse', 'nudity']);
        $this->upload()->assertUnprocessable()->assertJsonPath('code', 'photo_refused')
            ->assertJsonPath('message', 'This photo is not allowed here. Please choose one where you are fully dressed.');

        $this->assertSame(0, ProfilePhoto::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_the_wrong_face_can_try_again_and_stays_hidden(): void
    {
        $this->service(scan: ['ok'], faces: ['refuse', 'different_person']);
        $this->scanFace()->assertUnprocessable()->assertJsonPath('code', 'photo_needed');
        $this->upload();
        $this->scanFace()->assertUnprocessable()->assertJsonPath('code', 'face_refused');
        $this->as($this->asha)->getJson('/api/v1/me')->assertJsonPath('data.verification.next', 'face');
        $this->assertHidden();
    }

    public function test_doubts_go_to_an_admin_who_sees_both_pictures(): void
    {
        $this->service(scan: ['ok'], faces: ['review', 'different_person']);
        $this->upload();
        $this->scanFace()->assertOk()->assertJsonPath('data.verification', ['status' => 'review', 'next' => null]);
        $this->assertHidden();
        $photo = ProfilePhoto::sole();

        $this->get("/admin/photos/{$photo->id}/selfie")->assertRedirect('/admin/login');
        $this->admin()->get('/admin/photos')->assertOk()->assertSee('Asha')->assertSee('Different person');
        $this->get("/admin/photos/{$photo->id}/selfie")->assertOk();
        $this->post("/admin/photos/{$photo->id}/approve")->assertRedirect();

        $this->assertTrue($this->asha->fresh()->isVerified());
        $this->assertSame('verified', $this->asha->notifications()->sole()->type);
        $this->assertSame([], Storage::disk('local')->allFiles());

        // An approval can be taken back.
        $this->post("/admin/photos/{$photo->id}/reject", ['reason' => 'Not a photo of this person'])->assertRedirect();
        $this->assertHidden();
        $this->as($this->asha)->getJson('/api/v1/me')->assertJsonPath('data.verification', ['status' => 'rejected', 'next' => 'photo']);
    }

    public function test_without_the_service_an_admin_decides(): void
    {
        Http::fake(fn () => throw new ConnectionException('down'));
        $this->upload()->assertOk();
        $this->scanFace()->assertOk()->assertJsonPath('data.verification.status', 'review');
        $this->assertHidden();
        $this->admin()->get('/admin/photos')->assertOk()->assertSee('Not checked');
        $this->get('/admin/photos/check', ['X-Panel' => '1'])->assertOk()->assertSee('The service does not answer');
    }

    public function test_approved_people_change_their_photo_without_a_gap(): void
    {
        $old = ProfilePhoto::create(['user_id' => $this->asha->id, 'path' => 'profiles/1.jpg', 'status' => 'approved']);
        Storage::disk('public')->put($old->path, 'x');
        $this->asha->forceFill(['verification' => 'approved'])->save();

        $this->service(scan: ['ok'], same: false);
        $this->upload()->assertJsonPath('data.verification', ['status' => 'approved', 'next' => 'face']);
        $this->as($this->bibek)->getJson("/api/v1/people/{$this->asha->public_id}")->assertOk()->assertJsonPath('data.photo_url', $old->url());

        $this->service(scan: ['ok'], same: true);
        $this->upload()->assertJsonPath('data.verification', ['status' => 'approved', 'next' => null]);
        $this->assertModelMissing($old);
    }

    public function test_the_google_picture_is_checked_and_kept_for_the_person_alone(): void
    {
        $google = ['email' => 'new@gmail.com', 'name' => 'New', 'photo_url' => 'https://lh3.googleusercontent.com/a/x=s96-c'];
        $this->service(scan: ['refuse', 'no_face']);
        $this->postJson('/api/v1/auth/google', $google)->assertCreated();
        $user = User::query()->where('email', 'new@gmail.com')->sole();
        Http::assertSent(fn ($r) => $r->url() === 'https://lh3.googleusercontent.com/a/x=s720-c');
        Storage::disk('public')->assertExists($user->google_photo_path);
        $this->as($user)->getJson('/api/v1/me')->assertJsonPath('data.google_photo_url', url('storage/'.$user->google_photo_path));
        $this->as($user)->deleteJson('/api/v1/me')->assertOk();
        Storage::disk('public')->assertMissing($user->google_photo_path);
    }

    public function test_a_google_picture_with_nudity_is_not_kept(): void
    {
        $this->service(scan: ['refuse', 'nudity']);
        $this->postJson('/api/v1/auth/google', ['email' => 'new@gmail.com', 'name' => 'New', 'photo_url' => 'https://lh3.googleusercontent.com/a/x'])->assertCreated();
        $user = User::query()->where('email', 'new@gmail.com')->sole();
        $this->assertNull($user->google_photo_path);
        $this->assertNull($user->avatar_url);
    }

    public function test_the_admin_sees_the_numbers_of_the_service(): void
    {
        $day = ['day' => '2026-01-01', 'ok' => 5, 'review' => 1, 'refuse' => 2, 'failed' => 0];
        Http::fake([
            '*/v1/status*' => Http::response(['status' => 'ok', 'version' => '1.0.0', 'uptime_seconds' => 7200, 'days' => [$day], 'total' => ['scans' => 8, 'failed' => 0, 'denied' => 0] + $day,
                'faces' => ['ok' => 4, 'review' => 1, 'refuse' => 0], 'average_ms' => 41, 'reasons' => ['nudity' => 2], 'sources' => []]),
            '*/v1/logs*' => Http::response(['lines' => [['at' => '2026-01-01T10:20:30.000+05:45', 'event' => 'scan', 'source' => 'google', 'ref' => $this->asha->public_id, 'verdict' => 'refuse', 'reasons' => ['nudity'], 'ms' => 39]]]),
        ]);
        $this->admin()->get('/admin/photos')->assertOk()->assertSee('data-panel="'.route('admin.photos.safety').'"', false);
        $this->get('/admin/photos/check')->assertRedirect('/admin/photos');
        $this->get('/admin/photos/check', ['X-Panel' => '1'])->assertOk()
            ->assertSee('The service is healthy')->assertSee('41 ms')->assertSee('10:20:30')->assertSee('Asha')->assertSee('Google picture');
    }

    /** @param array<int, string> $scan verdict, then reasons */
    private function service(array $scan = ['ok'], array $faces = ['ok'], bool $same = false): void
    {
        $answer = fn (array $a) => Http::response(['verdict' => array_shift($a), 'reasons' => $a, 'scores' => ['same' => 0.4], 'ms' => 40]);
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['*/v1/scan' => $answer($scan), '*/v1/faces' => $answer($faces), '*/v1/same' => Http::response(['same' => $same]),
            '*googleusercontent.com/*' => Http::response(UploadedFile::fake()->image('g.jpg', 720, 720)->getContent())]);
    }

    private function upload(): TestResponse
    {
        return $this->as($this->asha)->postJson('/api/v1/me/photo', ['photo' => UploadedFile::fake()->image('me.jpg', 800, 800)]);
    }

    private function scanFace(): TestResponse
    {
        return $this->as($this->asha)->postJson('/api/v1/me/face', [
            'selfie' => UploadedFile::fake()->image('a.jpg', 720, 960), 'turned' => UploadedFile::fake()->image('b.jpg', 720, 960),
        ]);
    }

    private function assertHidden(): void
    {
        $this->as($this->bibek)->getJson("/api/v1/people/{$this->asha->public_id}")->assertNotFound();
        $this->getJson("/api/v1/guest/people/{$this->asha->public_id}")->assertNotFound();
    }

    private function admin(): static
    {
        return $this->actingAs(Admin::query()->firstOrCreate(['email' => 'a@b.c'], ['name' => 'Admin', 'password' => 'secret-pass']), 'admin');
    }
}
