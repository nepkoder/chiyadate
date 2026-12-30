<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\Meetup;
use App\Models\MeetupFeedback;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Signals that someone may need help: private meetup feedback and blocks. */
class SafetyController extends Controller
{
    use FiltersByDate;

    public function feedback(Request $request): View
    {
        $show = (string) $request->query('show');
        $range = $this->dateRange($request);

        return view('admin.feedback', [
            'show' => $show,
            'range' => $range,
            'average' => MeetupFeedback::query()->avg('rating'),
            'safe' => MeetupFeedback::query()->avg('felt_safe'),
            'feedback' => MeetupFeedback::query()->with(['user.approvedPhoto', 'meetup.participants.approvedPhoto'])
                ->when($show === 'unsafe', fn ($q) => $q->where('felt_safe', false))
                ->when($show === 'low', fn ($q) => $q->where('rating', '<=', 2))
                ->tap(fn ($q) => $this->whereInRange($q, 'created_at', $range))
                ->orderByRaw('felt_safe = 0 and checked_at is null desc')->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function check(MeetupFeedback $feedback): RedirectResponse
    {
        $feedback->forceFill(['checked_at' => now()])->save();

        return back()->with('done', 'Marked as checked.');
    }

    public function blocks(Request $request): View
    {
        $repeated = $request->query('show') === 'repeated';
        $count = fn (string $column) => Block::query()->from('blocks as other')->selectRaw('count(*)')->whereColumn("other.$column", "blocks.$column");

        return view('admin.blocks', [
            'repeated' => $repeated,
            'blocks' => Block::query()->select('blocks.*')
                ->selectSub($count('blocked_id'), 'times_blocked')
                ->with(['blocker.approvedPhoto', 'blocked' => fn ($q) => $q->with('approvedPhoto')->withCount('reports')])
                ->when($repeated, fn ($q) => $q->whereIn('blocked_id', Block::query()->select('blocked_id')->groupBy('blocked_id')->havingRaw('count(*) > 1')))
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    /** Reports, blocks and unsafe meetups added up per person, so patterns are easy to see. */
    public function watch(): View
    {
        $unsafe = MeetupFeedback::query()->selectRaw('count(*)')
            ->join('meetup_user', 'meetup_user.meetup_id', '=', 'meetup_feedback.meetup_id')
            ->whereColumn('meetup_user.user_id', 'users.id')->whereColumn('meetup_feedback.user_id', '!=', 'users.id')->where('felt_safe', false);

        return view('admin.watch', [
            'people' => User::query()->select('users.*')->with('approvedPhoto')->withCount(['reports', 'meetups'])
                ->selectSub($unsafe, 'unsafe_count')
                ->selectSub(Block::query()->selectRaw('count(*)')->whereColumn('blocked_id', 'users.id'), 'blocked_count')
                ->selectSub(Meetup::query()->selectRaw('count(*)')->whereColumn('cancelled_by', 'users.id'), 'cancelled_count')
                ->havingRaw('unsafe_count + reports_count + blocked_count > 0')
                ->orderByRaw('unsafe_count * 4 + reports_count * 3 + blocked_count * 2 desc')->orderBy('users.id')
                ->simplePaginate(25),
        ]);
    }
}
