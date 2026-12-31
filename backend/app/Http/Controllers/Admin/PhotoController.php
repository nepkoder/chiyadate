<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PhotoProblem;
use App\Enums\PhotoStatus;
use App\Enums\Verification;
use App\Http\Controllers\Controller;
use App\Models\ProfilePhoto;
use App\Models\User;
use App\Services\InsightsService;
use App\Services\PhotoScanner;
use App\Services\PhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PhotoController extends Controller
{
    public function index(Request $request): View
    {
        $unfinished = $request->query('show') === 'unfinished';
        $waiting = ProfilePhoto::query()->where('status', PhotoStatus::Pending)->whereNull('face_check')->has('user');

        return view('admin.photos', [
            'photos' => ($unfinished ? clone $waiting : ProfilePhoto::query()->toReview())->with('user.profile')->oldest('id')->paginate(24)->withQueryString(),
            'unfinished' => $unfinished,
            'counts' => ['review' => ProfilePhoto::query()->toReview()->count(), 'unfinished' => $waiting->count()],
        ]);
    }

    /** How the photo check service is doing, and what it found: the panel next to the photos, loaded by script. */
    public function safety(Request $request, PhotoScanner $scanner): View|RedirectResponse
    {
        if (! $request->hasHeader('X-Panel')) {
            return to_route('admin.photos.index');
        }
        $days = in_array($request->integer('days', 30), InsightsService::PERIODS, true) ? $request->integer('days', 30) : 30;
        $asked = microtime(true);
        $service = $scanner->status($days);
        $answeredIn = (int) round((microtime(true) - $asked) * 1000);
        $lines = $service ? $scanner->log(6) : [];
        $people = User::query()->toBase()->whereNull('deleted_at')->selectRaw('verification, count(*) as total')->groupBy('verification')->pluck('total', 'verification');

        return view('admin.photo-check', [
            'days' => $days, 'isSetUp' => $scanner->isSetUp(), 'service' => $service, 'answeredIn' => $answeredIn, 'lines' => $lines,
            'reasons' => collect($service['reasons'] ?? [])->mapWithKeys(fn ($n, $key) => [PhotoProblem::tryFrom($key)?->label() ?? $key => $n])->all(),
            'people' => collect([Verification::Approved, Verification::Review, Verification::Rejected, Verification::None])->mapWithKeys(fn ($v) => [$v === Verification::None ? 'Not yet' : $v->label() => (int) ($people[$v->value] ?? 0)])->all(),
            'users' => User::query()->whereIn('public_id', array_filter(array_column($lines, 'ref')))->get()->keyBy('public_id'),
        ]);
    }

    /** The live picture, only for admins and only while somebody has to look. */
    public function selfie(ProfilePhoto $photo): StreamedResponse
    {
        abort_if($photo->selfie_path === null || ! Storage::disk('local')->exists($photo->selfie_path), 404);

        return Storage::disk('local')->response($photo->selfie_path, headers: ['Cache-Control' => 'private, no-store']);
    }

    public function approve(Request $request, ProfilePhoto $photo, PhotoService $photos): RedirectResponse
    {
        $photos->approve($photo, $request->user());

        return back()->with('done', 'Approved. People can see this profile now.');
    }

    public function reject(Request $request, ProfilePhoto $photo, PhotoService $photos): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $photos->reject($photo, $request->user(), $data['reason']);

        return back()->with('done', 'Rejected. The person was asked for a new photo and face scan.');
    }
}
