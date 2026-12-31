<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MessageKind;
use App\Http\Controllers\Controller;
use App\Models\SupportMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Feedback and questions sent from the app, by members and guests. */
class MessageController extends Controller
{
    use FiltersByDate;

    public function index(Request $request): View
    {
        $done = $request->query('show') === 'done';
        $kind = MessageKind::tryFrom((string) $request->query('kind'));
        $range = $this->dateRange($request);

        return view('admin.messages', [
            'done' => $done,
            'kind' => $kind,
            'range' => $range,
            'average' => SupportMessage::query()->avg('rating'),
            'ratings' => SupportMessage::query()->whereNotNull('rating')->count(),
            'messages' => SupportMessage::query()->with(['user.approvedPhoto', 'handler'])
                ->when($done, fn ($q) => $q->whereNotNull('handled_at'), fn ($q) => $q->whereNull('handled_at'))
                ->when($kind, fn ($q) => $q->where('kind', $kind))
                ->tap(fn ($q) => $this->whereInRange($q, 'created_at', $range))
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function update(Request $request, SupportMessage $message): RedirectResponse
    {
        $data = $request->validate(['done' => ['required', 'boolean'], 'admin_note' => ['nullable', 'string', 'max:500']]);
        $done = (bool) $data['done'];

        $message->update([
            'admin_note' => $data['admin_note'] ?? $message->admin_note,
            'handled_by' => $done ? $request->user()->id : null,
            'handled_at' => $done ? now() : null,
        ]);

        return back()->with('done', $done ? 'Marked as done.' : 'Moved back to new.');
    }
}
