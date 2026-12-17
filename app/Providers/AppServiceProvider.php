<?php

namespace App\Providers;

use App\Services\PaymentGatewayManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGatewayManager::class);
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = Str::transliterate(Str::lower((string) $request->input('email')));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request) {
            $email = Str::transliterate(Str::lower((string) $request->input('email')));

            return Limit::perMinute(3)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('rsvp-submit', function (Request $request) {
            $slug = Str::lower((string) $request->route('slug'));

            return Limit::perMinute(5)->by('rsvp|'.$slug.'|'.$request->ip());
        });

        RateLimiter::for('guestbook-submit', function (Request $request) {
            $slug = Str::lower((string) $request->route('slug'));

            return Limit::perMinute(5)->by('guestbook|'.$slug.'|'.$request->ip());
        });

        RateLimiter::for('payment-webhook', function (Request $request) {
            $provider = Str::lower((string) $request->route('provider'));

            return Limit::perMinute(120)->by('payment-webhook|'.$provider.'|'.$request->ip());
        });
    }
}
