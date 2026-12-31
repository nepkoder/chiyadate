<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendBroadcast;
use App\Models\Broadcast;
use App\Models\DeviceToken;
use App\Models\User;
use App\Notifications\FcmChannel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PushController extends Controller
{
    public function create(Request $request): View
    {
        return view('admin.push', [
            'audiences' => SendBroadcast::AUDIENCES,
            'configured' => FcmChannel::isConfigured(),
            'memberPhones' => DeviceToken::query()->whereNotNull('user_id')->count(),
            'guestPhones' => DeviceToken::query()->ofGuests()->count(),
            'email' => $request->query('email'),
            'sent' => Broadcast::query()->with('admin')->latest('id')->paginate(10),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'audience' => ['required', Rule::in(array_keys(SendBroadcast::AUDIENCES))],
            'email' => ['required_if:audience,person', 'nullable', 'email'],
            'title' => ['required', 'string', 'max:60'],
            'body' => ['required', 'string', 'max:180'],
            'title_ne' => ['nullable', 'required_with:body_ne', 'string', 'max:60'],
            'body_ne' => ['nullable', 'required_with:title_ne', 'string', 'max:180'],
        ]);

        $count = SendBroadcast::count($data['audience'], $data['email'] ?? null);
        if ($count === 0) {
            throw ValidationException::withMessages(['audience' => $data['audience'] === 'guests' && ! FcmChannel::isConfigured()
                ? 'Guests only get push messages, and the push service is not set up yet.'
                : 'Nobody matches this choice right now.']);
        }

        // The same message twice within half a minute is a double click.
        if (! Cache::add('push:'.md5($request->user()->id.json_encode($data)), true, 30)) {
            return back()->with('problem', 'This message was just sent. Nothing was sent twice.');
        }

        SendBroadcast::dispatch(
            array_intersect_key($data, array_flip(['title', 'body', 'title_ne', 'body_ne'])),
            $data['audience'], $data['email'] ?? null,
        );

        Broadcast::query()->create([
            'admin_id' => $request->user()->id, 'title' => $data['title'], 'body' => $data['body'], 'people' => $count,
            'audience' => match ($data['audience']) {
                'person' => User::query()->where('email', $data['email'])->value('name') ?? 'One person',
                default => SendBroadcast::AUDIENCES[$data['audience']],
            },
        ]);

        return back()->with('done', "Sending to {$count} ".($count === 1 ? 'person.' : 'people.'));
    }
}
