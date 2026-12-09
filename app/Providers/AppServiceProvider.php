<?php

namespace App\Providers;

use App\Http\Controllers\Auth\AdminLogoutController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Models\CatalogProduct;
use App\Models\Customer;
use App\Models\CustomerPasskey;
use App\Models\FlightTicket;
use App\Models\User;
use Filament\Auth\Http\Controllers\LogoutController;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
            'catalog_product' => CatalogProduct::class,
            'user' => User::class,
            'customer' => Customer::class,
        ]);

        Passkeys::useUserModel(Customer::class);
        Passkeys::usePasskeyModel(CustomerPasskey::class);

        $this->configureRateLimiting();

        VerifyEmail::createUrlUsing(fn (object $notifiable): string => $this->verificationUrlFor($notifiable));

        VerifyEmail::toMailUsing(fn (object $notifiable, string $url): MailMessage => (new MailMessage)
            ->subject('Verifikasi email Anda - '.config('app.name'))
            ->greeting("Halo, {$notifiable->name}!")
            ->line('Terima kasih sudah mendaftar di El Wafa Travel. Klik tombol di bawah untuk memverifikasi alamat email Anda.')
            ->action('Verifikasi Email', $url)
            ->line('Setelah email terverifikasi, Anda bisa memesan tiket pesawat, tiket group, dan paket LA.')
            ->line('Jika Anda tidak merasa mendaftar, abaikan email ini.')
            ->salutation('Salam, Tim El Wafa Travel'));
    }

    /**
     * Build the verification link on APP_URL rather than the host of the current request. A customer registering
     * from the Android emulator reaches the API at 10.0.2.2, which no other device can open, and the host is part
     * of the signature, so the link cannot simply be edited afterwards. The link goes to a route that needs no web
     * session, so a customer who only uses the mobile app can open it in any browser.
     */
    private function verificationUrlFor(object $notifiable): string
    {
        URL::forceRootUrl(config('app.url'));

        try {
            return URL::temporarySignedRoute(
                'verification.confirm',
                now()->addMinutes(config('auth.verification.expire', 60)),
                [
                    'customer' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ],
            );
        } finally {
            URL::forceRootUrl(null);
        }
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

        RateLimiter::for('inquiries', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('payment-proofs', fn (Request $request): Limit => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
    }
}
