<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\PaymentProofStatus;
use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BookingInvoiceDownloadController extends Controller
{
    public function customer(Booking $booking): Response
    {
        Gate::authorize('view', $booking);

        return $this->download($booking);
    }

    public function admin(Booking $booking): Response
    {
        Gate::forUser(request()->user('admin'))->authorize('view', $booking);

        return $this->download($booking);
    }

    private function download(Booking $booking): Response
    {
        abort_unless($booking->status === BookingStatus::Paid, 404);

        $booking->load([
            'bookable.airline',
            'passengers',
            'paymentProofs' => fn ($query) => $query
                ->where('status', PaymentProofStatus::Approved)
                ->latest('reviewed_at'),
        ]);

        return Pdf::loadView('invoices.pdf', [
            'booking' => $booking,
            'company' => [
                'name' => config('app.name'),
                'address' => config('elwafa.address'),
                'whatsapp' => config('elwafa.whatsapp'),
                'email' => config('elwafa.email'),
            ],
            'logoPath' => public_path('images/brand/elwafa-logo.png'),
        ])
            ->setPaper('a4')
            ->download(($booking->invoice_number ?: $booking->code).'.pdf');
    }
}
