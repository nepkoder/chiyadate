<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LegalPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LegalController extends Controller
{
    public function edit(string $page): View
    {
        return view('admin.legal', ['key' => $page, 'page' => LegalPage::current($page)]);
    }

    public function update(Request $request, string $page): RedirectResponse
    {
        $data = $request->validate([
            'body_en' => ['required', 'string', 'max:20000'],
            'body_ne' => ['required', 'string', 'max:20000'],
        ], attributes: ['body_en' => 'English text', 'body_ne' => 'Nepali text']);
        LegalPage::query()->updateOrCreate(['key' => $page], $data);

        return back()->with('done', LegalPage::TITLES[$page]['en'].' published.');
    }
}
