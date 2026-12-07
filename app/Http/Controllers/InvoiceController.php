<?php

namespace App\Http\Controllers;

use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Invoice;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function show(Invoice $invoice): Response
    {
        $invoice->load([...Booking::productRelations('booking.bookable'), 'booking.passengers']);

        return Inertia::render('Bookings/Invoice', [
            'booking' => $invoice->booking === null
                ? null
                : BookingResource::make($invoice->booking)->resolve(),
            'invoice' => $invoice->details(),
            'isVoided' => $invoice->isVoided(),
            'backUrl' => route('filament.admin.resources.invoices.index'),
            'downloadUrl' => route('admin.invoices.download', ['invoice' => $invoice->invoice_number]),
        ]);
    }
}
