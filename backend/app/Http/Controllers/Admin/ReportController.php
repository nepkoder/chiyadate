<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $status = ReportStatus::tryFrom((string) $request->query('status')) ?? ReportStatus::Open;

        return view('admin.reports', [
            'status' => $status,
            'reports' => Report::query()->where('status', $status)
                ->with(['reporter.approvedPhoto', 'reported' => fn ($q) => $q->with('approvedPhoto')->withCount('reports'), 'handler'])
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function update(Request $request, Report $report, AccountService $accounts): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['dismiss', 'action', 'suspend'])],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $report->update([
            'status' => $data['decision'] === 'dismiss' ? ReportStatus::Dismissed : ReportStatus::Actioned,
            'admin_note' => $data['admin_note'] ?? null,
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]);
        if ($data['decision'] === 'suspend' && $report->reported->isActive()) {
            $accounts->suspend($report->reported, 'Report: '.$report->reason->label());
        }

        return back()->with('done', $data['decision'] === 'suspend' ? 'Report closed and account suspended.' : 'Report closed.');
    }
}
