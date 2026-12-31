<?php

namespace App\Services;

use App\Enums\PhotoProblem;
use App\Enums\PhotoStatus;
use App\Enums\Verification;
use App\Exceptions\ApiException;
use App\Models\Admin;
use App\Models\ProfilePhoto;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;

class PhotoService
{
    public function __construct(private readonly PhotoScanner $scanner) {}

    public function store(UploadedFile $file, string $folder, int $maxSide = 1080): string
    {
        return $this->save($this->encode($file->getContent(), $maxSide), $folder);
    }

    /**
     * A new profile photo. The photo check refuses what is clearly wrong, and nothing of that is kept.
     * Approved people who send another photo of themselves need no new face scan.
     */
    public function submit(User $user, UploadedFile $file): ProfilePhoto
    {
        $jpeg = $this->encode($file->getContent());
        $check = $this->scanner->photo($jpeg, $user);
        if ($check->refused()) {
            throw new ApiException($check->advice(), 422, 'photo_refused');
        }

        $photo = $user->photos()->create(['path' => $this->save($jpeg, 'profiles'), 'status' => PhotoStatus::Pending, 'photo_check' => $check->toArray()]);
        // Keep the approved photo; earlier unreviewed or rejected ones are replaced.
        $this->remove($user->photos()->whereKeyNot($photo->id)->whereNot('status', PhotoStatus::Approved)->get());

        $known = $user->isVerified() ? $user->approvedPhoto()->first() : null;
        if (! $user->isVerified()) {
            $user->forceFill(['verification' => Verification::None])->save(); // the face scan comes next
        } elseif ($known && $check->passed() && $this->scanner->samePerson($jpeg, (string) $this->disk()->get($known->path), $user)) {
            $this->accept($photo);
        }

        return $photo;
    }

    /** Compares the latest photo with the person in front of the camera. Then they are approved, or an admin looks. */
    public function scanFace(User $user, UploadedFile $selfie, UploadedFile $turned): Verification
    {
        $photo = $user->latestPhoto()->first();
        if ($photo?->status === PhotoStatus::Approved && $user->isVerified()) {
            return Verification::Approved;
        }
        if ($photo?->status !== PhotoStatus::Pending) {
            throw new ApiException(__('Please add a profile photo first.'), 422, 'photo_needed');
        }

        $live = $this->encode($selfie->getContent());
        $check = $this->scanner->faces((string) $this->disk()->get($photo->path), $live, $this->encode($turned->getContent()), $user);
        if ($check->refused()) {
            throw new ApiException($check->advice(), 422, 'face_refused');
        }
        $photo->update(['face_check' => $check->toArray()]);

        if ($check->passed() && PhotoCheck::from($photo->photo_check ?? ['verdict' => 'unchecked'])->passed()) {
            $this->accept($photo);

            return Verification::Approved;
        }

        $this->dropSelfie($photo);
        $photo->update(['selfie_path' => $this->save($live, 'selfies', 'local')]);
        if (! $user->isVerified()) {
            $user->forceFill(['verification' => Verification::Review])->save();
        }

        return Verification::Review;
    }

    public function approve(ProfilePhoto $photo, Admin $admin): void
    {
        $first = ! $photo->user?->isVerified();
        $this->accept($photo, $admin);
        $photo->user?->notify(new AppNotification($first ? 'verified' : 'photo_approved', target: 'people'));
    }

    /** Also takes back an approval: without an approved photo nobody is shown. */
    public function reject(ProfilePhoto $photo, Admin $admin, string $reason): void
    {
        $this->dropSelfie($photo);
        $photo->update([
            'status' => PhotoStatus::Rejected, 'rejection_reason' => $reason, 'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);
        if ($user = $photo->user) {
            if ($user->approvedPhoto()->doesntExist()) {
                $user->forceFill(['verification' => Verification::Rejected, 'verified_at' => null])->save();
            }
            $user->notify(new AppNotification('photo_rejected', target: 'verify'));
        }
    }

    /** Google's picture is never shown to others; it is offered as a profile photo. Nudity is not kept at all. */
    public function keepGooglePhoto(User $user, string $data): void
    {
        $jpeg = $this->encode($data);
        $check = $this->scanner->photo($jpeg, $user, 'google');
        $refused = $check->refused() && in_array(PhotoProblem::Nudity, $check->problems, true);
        $user->update($refused ? ['avatar_url' => null] : ['google_photo_path' => $this->save($jpeg, 'google')]);
    }

    public function forgetGooglePhoto(User $user): void
    {
        if ($user->google_photo_path !== null) {
            $this->disk()->delete($user->google_photo_path);
            $user->update(['google_photo_path' => null]);
        }
    }

    /** @param Collection<int, ProfilePhoto> $photos */
    public function remove(Collection $photos): void
    {
        foreach ($photos as $photo) {
            $this->disk()->delete($photo->path);
            $this->dropSelfie($photo);
            $photo->delete();
        }
    }

    private function accept(ProfilePhoto $photo, ?Admin $admin = null): void
    {
        $this->dropSelfie($photo);
        $photo->update([
            'status' => PhotoStatus::Approved, 'rejection_reason' => null, 'reviewed_by' => $admin?->id, 'reviewed_at' => now(),
        ]);
        $this->remove(ProfilePhoto::query()->where('user_id', $photo->user_id)->where('id', '<', $photo->id)->get());
        $photo->user?->forceFill(['verification' => Verification::Approved, 'verified_at' => $photo->user->verified_at ?? now()])->save();
    }

    private function dropSelfie(ProfilePhoto $photo): void
    {
        if ($photo->selfie_path !== null) {
            Storage::disk('local')->delete($photo->selfie_path);
            $photo->update(['selfie_path' => null]);
        }
    }

    /** Re-encoding shrinks the file and drops hidden data such as GPS location. */
    private function encode(string $data, int $maxSide = 1080): string
    {
        return (string) (new ImageManager(new Driver))
            ->decodeBinary($data)
            ->orient()
            ->scaleDown($maxSide, $maxSide)
            ->encode(new JpegEncoder(quality: 82, strip: true));
    }

    private function save(string $jpeg, string $folder, string $disk = 'public'): string
    {
        $path = $folder.'/'.Str::random(40).'.jpg';
        Storage::disk($disk)->put($path, $jpeg);

        return $path;
    }

    private function disk(): Filesystem
    {
        return Storage::disk('public');
    }
}
