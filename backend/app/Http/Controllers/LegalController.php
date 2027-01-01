<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\LegalPage;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public: /terms, /privacy, /child-safety and /delete-account. The app adds lang, theme and app=1 to match its own look. */
class LegalController extends Controller
{
    public function __invoke(Request $request, string $page): View
    {
        $language = in_array($request->query('lang'), ['en', 'ne'], true) ? $request->query('lang') : SetLocale::from($request);

        return view('legal', [
            'key' => $page,
            'page' => LegalPage::current($page),
            'language' => $language,
            'theme' => in_array($request->query('theme'), ['light', 'dark'], true) ? $request->query('theme') : null,
            'inApp' => $request->boolean('app'),
        ]);
    }
}
