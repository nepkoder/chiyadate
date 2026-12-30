<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(): View
    {
        return view('admin.admins', ['admins' => Admin::query()->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('add', [
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:190', 'unique:admins'],
            'password' => ['required', Password::min(8)],
        ]);
        $admin = Admin::query()->create($data);

        return back()->with('done', "{$admin->name} can sign in now.");
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current' => ['required', 'current_password:admin'],
            'new' => ['required', 'confirmed', Password::min(8), 'different:current'],
        ]);
        // A new remember token also ends "keep me signed in" on other computers.
        $request->user()->forceFill(['password' => $data['new'], 'remember_token' => Str::random(60)])->save();

        return back()->with('done', 'Your password is changed.');
    }

    public function destroy(Request $request, Admin $admin): RedirectResponse
    {
        if ($admin->is($request->user())) {
            return back()->with('problem', 'You cannot remove your own account.');
        }
        $admin->delete();

        return back()->with('done', "{$admin->name} can no longer sign in.");
    }
}
