<?php

namespace App\Http\Controllers\Auth\Concerns;

use Illuminate\Support\Facades\Auth;

/**
 * Website publik (guard "web") dan panel admin (guard "admin") berbagi satu sesi browser.
 * Logout di satu sisi hanya mengakhiri guard-nya sendiri, sehingga sisi lain tetap login.
 */
trait EndsGuardSession
{
    /**
     * @param  array<int, string>  $otherGuards
     */
    protected function endGuardSession(string $guard, array $otherGuards): void
    {
        Auth::guard($guard)->logout();

        $session = request()->session();

        if (collect($otherGuards)->contains(fn (string $other): bool => Auth::guard($other)->check())) {
            $session->migrate(true);
        } else {
            $session->invalidate();
        }

        $session->regenerateToken();
    }
}
