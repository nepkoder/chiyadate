<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(self::from($request));

        return $next($request);
    }

    public static function from(Request $request): string
    {
        $wanted = strtolower(substr((string) $request->header('Accept-Language'), 0, 2));

        return in_array($wanted, ['ne', 'np'], true) ? 'ne' : 'en';
    }
}
