<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PhotoStatus;
use App\Http\Controllers\Controller;
use App\Models\ProfilePhoto;
use App\Services\PhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PhotoController extends Controller
{
    public function index(): View
    {
        return view('admin.photos', [
            'photos' => ProfilePhoto::query()->where('status', PhotoStatus::Pending)
                ->has('user')->with('user.profile')->oldest('id')->paginate(24),
        ]);
    }

    public function approve(Request $request, ProfilePhoto $photo, PhotoService $photos): RedirectResponse
    {
        $photos->approve($photo, $request->user());

        return back()->with('done', 'Photo approved.');
    }

    public function reject(Request $request, ProfilePhoto $photo, PhotoService $photos): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $photos->reject($photo, $request->user(), $data['reason']);

        return back()->with('done', 'Photo rejected. The person was asked for a new one.');
    }
}
