<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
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
        RateLimiter::for('support', function (Request $request) {
            // Logged-in users: Max 5 per hour.
            if ($request->user()) {
                return Limit::perHour(5)->by($request->user()->id);
            }

            // Guests: max 1 per hour per IP address.
            return Limit::perHour(10)->by($request->ip());
        });
    }
}
