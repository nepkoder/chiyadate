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

    public function test_a_photo_opens_without_the_storage_link(): void
    {
        $this->service(scan: ['ok']);
        $url = $this->upload()->assertOk()->json('data.photo.url');
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        $this->get('/storage/profiles/nobody.jpg')->assertNotFound();
        Storage::disk('local')->put('selfies/a.jpg', 'x');
        $this->get('/storage/selfies/a.jpg')->assertNotFound(); // live pictures stay private
        $this->get('/storage/../private/selfies/a.jpg')->assertNotFound();
    }

    public function test_a_photo_that_cannot_be_saved_is_an_error_and_not_an_empty_profile(): void
    {
        $this->service(scan: ['ok']);
        $disk = Storage::disk('public');
        Storage::shouldReceive('disk')->with('public')->andReturn(tap(\Mockery::mock($disk), fn ($m) => $m->shouldReceive('put')->andReturnFalse()));
        $this->upload()->assertServerError();
        $this->assertSame(0, ProfilePhoto::count());
    }

    public function test_the_face_scan_needs_the_file_of_the_photo(): void
    {
        $this->service(scan: ['ok'], faces: ['ok']);
        $this->upload();
        Storage::disk('public')->delete(ProfilePhoto::sole()->path);
        $this->scanFace()->assertUnprocessable()->assertJsonPath('code', 'photo_needed');
    }

    public function test_admins_see_the_photo_the_person_chose(): void
    {
        $this->service(scan: ['ok']);
        $this->upload();
        $first = ProfilePhoto::sole();
        $this->admin()->get('/admin/users')->assertOk()->assertSee($first->url()); // also before it is approved
        $this->get("/admin/users/{$this->asha->public_id}")->assertOk()->assertSee($first->url());

        // With an approved photo, a newer one that still waits does not replace it.
        $first->update(['status' => 'approved']);
        $new = ProfilePhoto::create(['user_id' => $this->asha->id, 'path' => 'profiles/new.jpg']);
        $this->get('/admin/users')->assertSee($first->url())->assertDontSee($new->url());
    }

    public function test_the_admin_sees_the_numbers_of_the_service(): void
    {
        $day = ['day' => '2026-01-01', 'ok' => 5, 'review' => 1, 'refuse' => 2, 'failed' => 0];
        Http::fake([
            '*/v1/status*' => Http::response(['status' => 'ok', 'version' => '1.0.0', 'uptime_seconds' => 7200, 'days' => [$day], 'total' => ['scans' => 8, 'failed' => 0, 'denied' => 0] + $day,
                'faces' => ['ok' => 4, 'review' => 1, 'refuse' => 0], 'average_ms' => 41, 'reasons' => ['nudity' => 2], 'sources' => []]),
            '*/v1/logs*' => Http::response(['lines' => [['at' => '2026-01-01T10:20:30.000+05:45', 'event' => 'scan', 'source' => 'profile', 'ref' => $this->asha->public_id, 'verdict' => 'refuse', 'reasons' => ['nudity'], 'ms' => 39]]]),
        ]);
        $this->admin()->get('/admin/photos')->assertOk()->assertSee('data-panel="'.route('admin.photos.safety').'"', false);
        $this->get('/admin/photos/check')->assertRedirect('/admin/photos');
        $this->get('/admin/photos/check', ['X-Panel' => '1'])->assertOk()
            ->assertSee('The service is healthy')->assertSee('41 ms')->assertSee('10:20:30')->assertSee('Asha')->assertSee('Profile photo');
    }

    /** @param array<int, string> $scan verdict, then reasons */
    private function service(array $scan = ['ok'], array $faces = ['ok'], bool $same = false): void
    {
        $answer = fn (array $a) => Http::response(['verdict' => array_shift($a), 'reasons' => $a, 'scores' => ['same' => 0.4], 'ms' => 40]);
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['*/v1/scan' => $answer($scan), '*/v1/faces' => $answer($faces), '*/v1/same' => Http::response(['same' => $same])]);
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
