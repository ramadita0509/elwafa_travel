<?php

namespace App\Providers;

use App\Http\Controllers\Auth\AdminLogoutController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Models\Customer;
use App\Models\CustomerPasskey;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use App\Models\User;
use Filament\Auth\Http\Controllers\LogoutController;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController as FortifyAuthenticatedSessionController;
use Laravel\Passkeys\Passkeys;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LogoutController::class, AdminLogoutController::class);
        $this->app->bind(FortifyAuthenticatedSessionController::class, AuthenticatedSessionController::class);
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
            'customer' => Customer::class,
        ]);

        Passkeys::useUserModel(Customer::class);
        Passkeys::usePasskeyModel(CustomerPasskey::class);

        $this->configureRateLimiting();

        VerifyEmail::toMailUsing(fn (object $notifiable, string $url): MailMessage => (new MailMessage)
            ->subject('Verifikasi email Anda - '.config('app.name'))
            ->greeting("Halo, {$notifiable->name}!")
            ->line('Terima kasih sudah mendaftar di El Wafa Travel. Klik tombol di bawah untuk memverifikasi alamat email Anda.')
            ->action('Verifikasi Email', $url)
            ->line('Setelah email terverifikasi, Anda bisa memesan tiket pesawat dan paket umroh.')
            ->line('Jika Anda tidak merasa mendaftar, abaikan email ini.')
            ->salutation('Salam, Tim El Wafa Travel'));
    }

    /**
     * Named limiters keep separate counters, so a tight limit on one route does not eat into another's.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('mobile-auth', fn (Request $request): Limit => Limit::perMinute(10)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));

        RateLimiter::for('booking-check', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('verification-emails', fn (Request $request): Limit => Limit::perMinute(3)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('payment-proofs', fn (Request $request): Limit => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
    }
}
