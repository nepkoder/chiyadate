<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserStatus;
use App\Enums\Verification;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Report;
use App\Models\User;
use App\Services\AccountService;
use App\Services\ActivityLogger;
use App\Services\JourneyService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    use ExportsCsv;

    public function index(Request $request): View
    {
        return view('admin.users.index', [
            'users' => $this->people($request)->paginate(25)->withQueryString(),
            'search' => trim((string) $request->query('search')),
            'status' => UserStatus::tryFrom((string) $request->query('status')),
            'verification' => Verification::tryFrom((string) $request->query('verification')),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $people = $this->people($request);

        return $this->csv('people', $people->with('interests'), fn (User $user) => [
            'ID' => $user->public_id, 'Name' => $user->name, 'Email' => $user->trashed() ? '' : $user->email, 'Status' => $user->status->value, 'Verification' => $user->verification->label(),
            'Age' => $user->profile?->age(), 'Gender' => $user->profile?->gender->label(),
            'Looking for' => $user->purposes()->map->label()->join(', '), 'Interests' => $user->interests->pluck('name')->join(', '),
            'Favourite Chiya' => $user->profile?->favouriteTea?->name,
            'Invitations sent' => $user->sent_count, 'Invitations received' => $user->received_count, 'Meetups' => $user->meetups_count,
            'Reports' => $user->reports_count, 'Joined' => $user->created_at, 'Last seen' => $user->last_active_at,
        ]);
    }

    private function people(Request $request): Builder
    {
        $search = trim((string) $request->query('search'));
        $status = UserStatus::tryFrom((string) $request->query('status'));
        $verification = Verification::tryFrom((string) $request->query('verification'));

        return User::query()->withTrashed()
            ->with(['profile.favouriteTea', 'approvedPhoto', 'latestPhoto', 'purposeRows'])
            ->withCount(['sentInvitations as sent_count', 'receivedInvitations as received_count', 'meetups', 'reports', 'deviceTokens'])
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('public_id', $search));
            })
            ->when($status, fn ($q) => $q->where('status', $status), fn ($q) => $q->whereNull('deleted_at'))
            ->when($verification, fn ($q) => $q->where('verification', $verification))
            ->latest('id');
    }

    /** The full page, or only the details when the side drawer asks for them. */
    public function show(Request $request, User $user, ActivityLogger $log, JourneyService $journeys): View
    {
        $user->load(['profile.favouriteTea', 'purposeRows', 'interests', 'latestPhoto', 'approvedPhoto']);

        return view($request->header('X-Drawer') ? 'admin.users.details' : 'admin.users.show', [
            'user' => $user,
            'meetups' => $user->meetups()->with('participants.approvedPhoto')->latest('starts_at')->limit(20)->get(),
            'reports' => Report::query()->where('reported_id', $user->id)->with('reporter')->latest('id')->limit(10)->get(),
            'activity' => $log->read($log->today(), ['search' => $user->public_id], perPage: 12)['entries'],
            'sessions' => $journeys->sessions(8, $user),
            'sent' => Invitation::query()->where('sender_id', $user->id)->count(),
            'received' => Invitation::query()->where('recipient_id', $user->id)->count(),
        ]);
    }

    public function suspend(Request $request, User $user, AccountService $accounts): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $accounts->suspend($user, $data['reason']);

        return back()->with('done', "{$user->name} is suspended and signed out.");
    }

    public function reactivate(User $user, AccountService $accounts): RedirectResponse
    {
        abort_unless($user->status === UserStatus::Suspended, 409);
        $accounts->reactivate($user);

        return back()->with('done', "{$user->name} can sign in again.");
    }
}
