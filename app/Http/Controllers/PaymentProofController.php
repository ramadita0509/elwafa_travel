<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\SubmitPaymentProof;
use App\Http\Requests\StorePaymentProofRequest;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;

class PaymentProofController extends Controller
{
    public function store(StorePaymentProofRequest $request, Booking $booking, SubmitPaymentProof $submitPaymentProof): RedirectResponse
    {
        $submitPaymentProof->handle(
            $booking,
            $request->file('receipt'),
            $request->validated('sender_bank'),
            $request->validated('sender_name'),
        );

        return to_route('bookings.show', $booking)->with('success', 'Bukti transfer terkirim. Kami akan memverifikasi secepatnya.');
    }
}
