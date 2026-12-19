<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Surface N+1 queries during development and tests; never break production requests.
        Model::preventLazyLoading(! $this->app->isProduction());

        $tooMany = fn (string $message) => function (Request $request, array $headers) use ($message) {
            return response()->json(['message' => $message], 429, $headers);
        };

        RateLimiter::for('public-api', fn (Request $request) => in_array($request->ip(), config('prachaar.public_api.unthrottled_ips'), true)
            ? Limit::none()
            : Limit::perMinute((int) config('prachaar.public_api.rate_limit'))
                ->by($request->ip())->response($tooMany('Too many requests. Please try again shortly.')));

        // Login: 5/min per normalised email + IP, and 20/min per IP.
        RateLimiter::for('admin-login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.strtolower(is_string($request->input('email')) ? $request->input('email') : '').'|'.$request->ip())
                ->response($tooMany('Too many login attempts. Please try again shortly.')),
            Limit::perMinute(20)->by('login-ip:'.$request->ip())
                ->response($tooMany('Too many login attempts. Please try again shortly.')),
        ]);

        RateLimiter::for('admin-password', fn (Request $request) => Limit::perMinute(5)
            ->by('password:'.($request->user()?->getAuthIdentifier() ?? $request->ip()))
            ->response($tooMany('Too many attempts. Please try again shortly.')));

        // Admin management: generous per-admin budget, stricter for uploads.
        RateLimiter::for('admin-api', fn (Request $request) => Limit::perMinute(240)
            ->by('admin-api:'.($request->user()?->getAuthIdentifier() ?? $request->ip()))
            ->response($tooMany('Too many requests. Please slow down.')));

        RateLimiter::for('admin-upload', fn (Request $request) => Limit::perMinute(20)
            ->by('admin-upload:'.($request->user()?->getAuthIdentifier() ?? $request->ip()))
            ->response($tooMany('Too many uploads. Please try again shortly.')));

        RateLimiter::for('inquiries', fn (Request $request) => [
            Limit::perMinute((int) config('prachaar.inquiries.per_minute'))->by('inq-m:'.$request->ip())
                ->response($tooMany('Too many inquiries. Please wait a moment and try again.')),
            Limit::perHour((int) config('prachaar.inquiries.per_hour'))->by('inq-h:'.$request->ip())
                ->response($tooMany('Too many inquiries. Please try again later.')),
        ]);
    }
}
