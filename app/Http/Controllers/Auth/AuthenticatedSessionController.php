<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\EndsGuardSession;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController as FortifyAuthenticatedSessionController;

/**
 * Logout website publik tanpa ikut mengeluarkan sesi panel admin.
 */
class AuthenticatedSessionController extends FortifyAuthenticatedSessionController
{
    use EndsGuardSession;

    public function destroy(Request $request): LogoutResponse
    {
        $this->endGuardSession(config('fortify.guard'), ['admin']);

        return app(LogoutResponse::class);
    }
}
