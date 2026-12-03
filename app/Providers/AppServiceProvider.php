<?php

namespace App\Providers;

use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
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
    }
}
