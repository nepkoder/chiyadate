<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Shows the daily log files in storage/logs/activity. */
class ActivityController extends Controller
{
    private const PER_PAGE = 50;

    public function index(Request $request, ActivityLogger $activity): View
    {
        $date = (string) $request->query('date', $activity->today());
        $filters = [
            'search' => trim((string) $request->query('search')),
            'action' => (string) $request->query('action'),
            'actor' => (string) $request->query('actor'),
            'failed' => $request->boolean('failed'),
        ];
        $page = max(1, $request->integer('page', 1));
        $result = $activity->read($date, $filters, $page, self::PER_PAGE);

        return view('admin.activity', [
            'date' => $date,
            'today' => $activity->today(),
            'dates' => $activity->dates(),
            'filters' => $filters,
            'actions' => config('activity') + collect(config('tracking.events'))->mapWithKeys(fn ($label, $name) => ['app.'.$name => 'App: '.($name === 'screen' ? 'Opened a screen' : $label)])->all(),
            'hasFile' => is_file($activity->path($date)),
            'entries' => (new LengthAwarePaginator($result['entries'], $result['total'], self::PER_PAGE, $page, ['path' => $request->url()]))
                ->withQueryString(),
        ]);
    }

    public function download(string $date, ActivityLogger $activity): BinaryFileResponse
    {
        abort_unless(is_file($activity->path($date)), 404);

        return response()->download($activity->path($date));
    }
}
