<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\PaymentProofStatus;
use App\Models\Booking;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BookingInvoiceDownloadController extends Controller
{
    public function customer(Booking $booking): Response
    {
        Gate::authorize('view', $booking);

        $booking->load(['invoice', ...Booking::productRelations(), 'passengers']);
        $invoice = $booking->invoice;
        abort_unless($booking->status === BookingStatus::Paid && $invoice !== null && ! $invoice->isVoided(), 404);

        $booking->load(['paymentProofs' => fn ($query) => $query
            ->where('status', PaymentProofStatus::Approved)
            ->latest('reviewed_at')]);

        return $this->download($invoice, $booking);
    }

    public function admin(Invoice $invoice): Response
    {
        $invoice->load([
            ...Booking::productRelations('booking.bookable'),
            'booking.passengers',
            'booking.paymentProofs' => fn ($query) => $query
                ->where('status', PaymentProofStatus::Approved)
                ->latest('reviewed_at'),
        ]);

        return $this->download($invoice, $invoice->booking);
    }

    private function download(Invoice $invoice, ?Booking $booking): Response
    {
        return Pdf::loadView('invoices.pdf', [
            'booking' => $booking,
            'invoice' => $invoice->details(),
            'isVoided' => $invoice->isVoided(),
            'company' => [
                'name' => config('app.name'),
                'address' => config('elwafa.address'),
                'whatsapp' => config('elwafa.whatsapp'),
                'email' => config('elwafa.email'),
            ],
            'logoPath' => public_path('images/brand/elwafa-logo.png'),
        ])
            ->setPaper('a4')
            ->download($invoice->invoice_number.'.pdf');
    }
}
