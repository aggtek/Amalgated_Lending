<?php

namespace App\Providers;

use App\Support\AuthRateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('liveness', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('face_verify', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });

        /** Borrower + legacy login: 5 failed attempts per 5 minutes (per username + IP). */
        RateLimiter::for('auth-login', function (Request $request) {
            return Limit::perMinutes(5, 5)
                ->by(AuthRateLimiter::loginIdentifier($request))
                ->after(fn ($response) => AuthRateLimiter::shouldCountFailedAuthResponse($response));
        });

        /** Admin login: 5 failed attempts per 5 minutes (per username + IP). */
        RateLimiter::for('auth-admin-login', function (Request $request) {
            return Limit::perMinutes(5, 5)
                ->by(AuthRateLimiter::loginIdentifier($request))
                ->after(fn ($response) => AuthRateLimiter::shouldCountFailedAuthResponse($response));
        });

        /** OTP verification: 10 failed attempts per 10 minutes (per username + IP). */
        RateLimiter::for('auth-otp-verify', function (Request $request) {
            return Limit::perMinutes(10, 10)
                ->by(AuthRateLimiter::loginIdentifier($request))
                ->after(fn ($response) => AuthRateLimiter::shouldCountFailedAuthResponse($response));
        });

        RateLimiter::for('auth-register', function (Request $request) {
            return Limit::perMinute(6)->by($request->ip());
        });

        /** Password reset + OTP request: 5 per hour. */
        RateLimiter::for('auth-password-reset', function (Request $request) {
            return Limit::perHour(5)->by($request->ip());
        });
    }
}
