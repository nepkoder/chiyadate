<?php

namespace App\Providers;

use App\Services\AppTracker;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Catch N+1 queries and typos while developing, never in production.
        Model::shouldBeStrict(! $this->app->isProduction());
        URL::forceHttps($this->app->isProduction()); // photo links stay https behind a proxy
        Paginator::defaultView('admin.partials.pagination');

        $who = fn (Request $request) => $request->user()?->id ?: $request->ip();
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($who($request)));
        RateLimiter::for('sign-in', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('uploads', fn (Request $request) => Limit::perHour(20)->by('uploads:'.$who($request)));
        RateLimiter::for('faces', fn (Request $request) => Limit::perHour(15)->by('faces:'.$who($request)));
        RateLimiter::for('reports', fn (Request $request) => Limit::perHour(20)->by('reports:'.$who($request)));
        RateLimiter::for('messages', fn (Request $request) => [
            Limit::perHour(10)->by('messages:'.($request->user('sanctum')?->id ?? AppTracker::guest($request) ?? $request->ip())),
            Limit::perHour(60)->by('messages-ip:'.$request->ip()), // many phones can share one address
        ]);
        RateLimiter::for('admin-login', fn (Request $request) => Limit::perMinute(5)->by($request->input('email').'|'.$request->ip()));
    }
}
