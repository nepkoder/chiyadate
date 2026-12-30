<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin forms are sent by script. They get the next address instead of a redirect,
 * so the page can be swapped in place and still show the saved or error message.
 */
class RedirectInPlace
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        return $request->hasHeader('X-In-Place') && $response instanceof RedirectResponse
            ? response()->json(['to' => $response->getTargetUrl()])
            : $response;
    }
}
