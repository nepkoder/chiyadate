<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Venue;
use App\Services\PhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VenueController extends Controller
{
    public function __construct(private readonly PhotoService $photos) {}

    public function index(Request $request): View
    {
        return view('admin.venues', [
            'venues' => Venue::query()->withCount(['invitations', 'meetups'])->orderBy('name')->paginate(25)->withQueryString(),
            'venue' => Venue::query()->find($request->integer('edit')) ?? new Venue,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Venue);
    }

    public function update(Request $request, Venue $venue): RedirectResponse
    {
        return $this->save($request, $venue);
    }

    public function destroy(Venue $venue): RedirectResponse
    {
        if ($venue->photo_path) {
            Storage::disk('public')->delete($venue->photo_path);
        }
        $venue->delete(); // past meetups keep the place name

        return redirect()->route('admin.venues.index')->with('done', 'Chiya Spot removed.');
    }

    private function save(Request $request, Venue $venue): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'opens_at' => ['nullable', 'required_with:closes_at', 'date_format:H:i'],
            'closes_at' => ['nullable', 'required_with:opens_at', 'date_format:H:i', 'different:opens_at'],
            'map_url' => ['nullable', 'url:https', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $old = $venue->photo_path;
        $venue->fill(Arr::except($data, 'photo') + ['is_active' => $request->boolean('is_active')]);
        if ($request->hasFile('photo')) {
            $venue->photo_path = $this->photos->store($request->file('photo'), 'venues', 1400);
        } elseif ($request->boolean('remove_photo')) {
            $venue->photo_path = null;
        }
        $venue->save();
        if ($old && $old !== $venue->photo_path) {
            Storage::disk('public')->delete($old);
        }

        return redirect()->route('admin.venues.index')->with('done', "{$venue->name} saved.");
    }
}
