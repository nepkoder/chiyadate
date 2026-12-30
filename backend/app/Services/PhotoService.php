<?php

namespace App\Services;

use App\Enums\PhotoStatus;
use App\Models\Admin;
use App\Models\ProfilePhoto;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;

class PhotoService
{
    /** Re-encoding shrinks the file and drops hidden data such as GPS location. */
    public function store(UploadedFile $file, string $folder, int $maxSide = 1080): string
    {
        $image = (new ImageManager(new Driver))
            ->decodePath($file->getRealPath())
            ->orient()
            ->scaleDown($maxSide, $maxSide)
            ->encode(new JpegEncoder(quality: 82, strip: true));

        $path = $folder.'/'.Str::random(40).'.jpg';
        Storage::disk('public')->put($path, (string) $image);

        return $path;
    }

    public function submit(User $user, UploadedFile $file): ProfilePhoto
    {
        $photo = $user->photos()->create([
            'path' => $this->store($file, 'profiles'),
            'status' => PhotoStatus::Pending,
        ]);

        // Keep the approved photo; earlier unreviewed or rejected ones are replaced.
        $this->remove($user->photos()->whereKeyNot($photo->id)->whereNot('status', PhotoStatus::Approved)->get());

        return $photo;
    }

    public function approve(ProfilePhoto $photo, Admin $admin): void
    {
        $photo->update([
            'status' => PhotoStatus::Approved, 'rejection_reason' => null, 'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);
        $this->remove(ProfilePhoto::query()->where('user_id', $photo->user_id)->where('id', '<', $photo->id)->get());
        $photo->user?->notify(new AppNotification('photo_approved'));
    }

    public function reject(ProfilePhoto $photo, Admin $admin, string $reason): void
    {
        $photo->update([
            'status' => PhotoStatus::Rejected, 'rejection_reason' => $reason, 'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);
        $photo->user?->notify(new AppNotification('photo_rejected'));
    }

    /** @param Collection<int, ProfilePhoto> $photos */
    public function remove(Collection $photos): void
    {
        foreach ($photos as $photo) {
            Storage::disk('public')->delete($photo->path);
            $photo->delete();
        }
    }
}
