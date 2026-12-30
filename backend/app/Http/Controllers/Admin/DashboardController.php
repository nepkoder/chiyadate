<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MeetupStatus;
use App\Enums\PhotoStatus;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Meetup;
use App\Models\MeetupFeedback;
use App\Models\ProfilePhoto;
use App\Models\Report;
use App\Services\InsightsService;
use App\Services\JourneyService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, InsightsService $insights): View
    {
        return view('admin.dashboard', $insights->for($request->integer('days', 30)) + [
            'attention' => [
                ['open reports', Report::query()->where('status', ReportStatus::Open)->count(), route('admin.reports.index'), 'flag'],
                ['photos to review', ProfilePhoto::query()->where('status', PhotoStatus::Pending)->has('user')->count(), route('admin.photos.index'), 'image'],
                ['felt unsafe', MeetupFeedback::query()->needsCheck()->count(), route('admin.feedback.index', ['show' => 'unsafe']), 'shield-alert'],
            ],
            'nextMeetups' => Meetup::query()->where('status', MeetupStatus::Upcoming)->where('starts_at', '>=', now())->with('participants.approvedPhoto')->orderBy('starts_at')->limit(3)->get(),
        ]);
    }

    /** Where people go in the app, and where they stop. */
    public function journeys(Request $request, JourneyService $journeys, InsightsService $insights): View
    {
        $days = in_array($request->integer('days', 30), InsightsService::PERIODS, true) ? $request->integer('days', 30) : 30;

        return view('admin.journeys', $journeys->for($days) + ['days' => $days, 'sessions' => $journeys->sessions(20), 'hours' => $insights->busyHours($days), 'cohorts' => $insights->comeBack()]);
    }
}
