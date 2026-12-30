<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(): View
    {
        return view('admin.login');
    }

    public function store(Request $request, ActivityLogger $activity): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        if (! Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $activity->write('admin.login', 'Admin sign-in failed', null, ['status' => 422, 'ip' => $request->ip()]);

            throw ValidationException::withMessages(['email' => 'That email and password do not match.']);
        }

        $request->session()->regenerate();
        $admin = Auth::guard('admin')->user();
        $admin->update(['last_login_at' => now()]);
        $activity->write('admin.login', 'Admin signed in', $admin, ['status' => 200, 'ip' => $request->ip()]);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->attributes->set('actor', $request->user());
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
