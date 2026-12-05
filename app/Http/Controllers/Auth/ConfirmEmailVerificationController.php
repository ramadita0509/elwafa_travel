<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Verifikasi email dari link di email tanpa harus login di browser. Customer yang daftar lewat aplikasi mobile
 * membuka link ini di browser HP yang belum punya sesi web; signature dan masa berlaku link sudah cukup sebagai bukti.
 */
class ConfirmEmailVerificationController extends Controller
{
    public function __invoke(Request $request, Customer $customer, string $hash): Response|RedirectResponse
    {
        abort_unless(hash_equals(sha1($customer->getEmailForVerification()), $hash), 403);

        if (! $customer->hasVerifiedEmail() && $customer->markEmailAsVerified()) {
            event(new Verified($customer));
        }

        if ($request->user()?->is($customer)) {
            return redirect()->to(route('dashboard', absolute: false).'?verified=1');
        }

        return Inertia::render('Auth/EmailVerified', [
            'email' => $customer->email,
        ]);
    }
}
