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
            ->brandLogoHeight('2.25rem')
            ->font('Plus Jakarta Sans')
            ->darkMode(false)
            ->topbar(false)
            ->colors([
                'primary' => [
                    50 => '#EEF6F3',
                    100 => '#E3F0EC',
                    200 => '#CFE3DD',
                    300 => '#9FC4BA',
                    400 => '#5E9E8E',
                    500 => '#2B7A68',
                    600 => '#0E5A4D',
                    700 => '#0C4D42',
                    800 => '#0A3F37',
                    900 => '#08332D',
                    950 => '#052420',
                ],
                'gray' => [
                    50 => '#F6F7F5',
                    100 => '#F1F4F2',
                    200 => '#E3E8E5',
                    300 => '#CFD8D4',
                    400 => '#8A9893',
                    500 => '#56635F',
                    600 => '#3E4A46',
                    700 => '#2E3936',
                    800 => '#222C29',
                    900 => '#16211F',
                    950 => '#0D1513',
                ],
                'warning' => [
                    50 => '#FFF8E8',
                    100 => '#FFF1E0',
                    200 => '#F2DDA8',
                    300 => '#F2C76B',
                    400 => '#E6B04A',
                    500 => '#C98A1E',
                    600 => '#A86A0E',
                    700 => '#8A3B00',
                    800 => '#6E3000',
                    900 => '#4A2000',
                    950 => '#3A2800',
                ],
                'success' => Color::hex('#0E5A4D'),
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
