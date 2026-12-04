<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\EndsGuardSession;
use Filament\Auth\Http\Controllers\LogoutController;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Filament\Facades\Filament;

/**
 * Logout panel admin tanpa ikut mengeluarkan sesi website publik.
 */
class AdminLogoutController extends LogoutController
{
    use EndsGuardSession;

    public function __invoke(): LogoutResponse
    {
        $this->endGuardSession(Filament::getAuthGuard(), ['web']);

        return app(LogoutResponse::class);
    }
}
