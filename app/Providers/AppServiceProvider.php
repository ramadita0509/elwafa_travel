<?php

namespace App\Providers;

use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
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
        Relation::enforceMorphMap([
            'flight_ticket' => FlightTicket::class,
            'umroh_package' => UmrohPackage::class,
            'user' => User::class,
        ]);

        $this->configureRateLimiting();
    }

    /**
     * Named limiters keep separate counters, so a tight limit on one route does not eat into another's.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('mobile-auth', fn (Request $request): Limit => Limit::perMinute(10)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));

        RateLimiter::for('booking-check', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('payment-proofs', fn (Request $request): Limit => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
    }
}
