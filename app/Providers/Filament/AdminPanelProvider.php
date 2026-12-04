<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->authGuard('admin')
            ->brandName('Elwafa Admin')
            ->brandLogo(fn (): View => view('filament.admin.brand-logo'))
            ->brandLogoHeight('2.75rem')
            ->favicon(asset('favicon.svg'))
            ->font('Plus Jakarta Sans')
            ->darkMode(false)
            ->topbar(false)
            ->colors([
                'primary' => [
                    50 => '#EBF1FA',
                    100 => '#DCE7F6',
                    200 => '#B9CEEB',
                    300 => '#86A8D8',
                    400 => '#4F7EC0',
                    500 => '#2559A8',
                    600 => '#0C3070',
                    700 => '#09285B',
                    800 => '#071F4A',
                    900 => '#05163A',
                    950 => '#030E26',
                ],
                'gray' => [
                    50 => '#F6F7FA',
                    100 => '#F1F3F8',
                    200 => '#E1E6EF',
                    300 => '#CBD3E1',
                    400 => '#8791A6',
                    500 => '#525E75',
                    600 => '#3B4559',
                    700 => '#2A3345',
                    800 => '#1E2636',
                    900 => '#121A2B',
                    950 => '#0A0F1C',
                ],
                'warning' => [
                    50 => '#FFF4E8',
                    100 => '#FFE8D1',
                    200 => '#FFD0A0',
                    300 => '#FFA03A',
                    400 => '#FF9A2E',
                    500 => '#F4821F',
                    600 => '#E06A0A',
                    700 => '#8F3F06',
                    800 => '#8F3F06',
                    900 => '#5E2A04',
                    950 => '#3F1B02',
                ],
                'success' => Color::hex('#0C3070'),
            ])
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('filament.admin.theme'))
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make('Pengaturan')->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
