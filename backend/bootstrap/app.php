<?php

use App\Http\Middleware\EnsureAccountReady;
use App\Http\Middleware\LogActivity;
use App\Http\Middleware\RedirectInPlace;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [SetLocale::class, LogActivity::class]);
        // It must also catch the redirect to the login page.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: RedirectInPlace::class);
        $middleware->alias(['ready' => EnsureAccountReady::class]);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Friendly, translated words for the errors Laravel raises by itself.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            return $request->is('api/*') ? response()->json(['message' => __('Please sign in again.'), 'code' => 'signed_out'], 401) : null;
        });
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            return $request->is('api/*')
                ? response()->json(['message' => __('Too many tries. Please wait a moment.'), 'code' => 'too_many'], 429, $e->getHeaders())
                : null;
        });
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            // Never leak class names such as "No query results for model".
            $message = $e->getPrevious() || $e->getMessage() === '' ? __('This is no longer available.') : $e->getMessage();

            return $request->is('api/*') ? response()->json(['message' => $message, 'code' => 'not_found'], 404) : null;
        });
    })->create();
