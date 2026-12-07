<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\CancelBooking;
use App\Enums\BookingStatus;
use App\Http\Resources\BankAccountResource;
use App\Http\Resources\BookingResource;
use App\Models\BankAccount;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        $bookings = $request->user()->bookings()
            ->with(Booking::productRelations())
            ->latest()
            ->paginate(10);

        return Inertia::render('Bookings/Index', [
            'bookings' => BookingResource::collection($bookings),
        ]);
    }

    public function show(Booking $booking): Response
    {
        Gate::authorize('view', $booking);

        $booking->load(['invoice', ...Booking::productRelations(), 'passengers', 'paymentProofs' => fn ($query) => $query->latest()]);

        return Inertia::render('Bookings/Show', [
            'booking' => BookingResource::make($booking)->resolve(),
            'bankAccounts' => BankAccountResource::collection(BankAccount::active()->get())->resolve(),
        ]);
    }

    public function invoice(Booking $booking): Response
    {
        Gate::authorize('view', $booking);

        $booking->load(['invoice', ...Booking::productRelations(), 'passengers']);

        return $this->renderInvoice($booking);
    }

    private function renderInvoice(Booking $booking): Response
    {
        $invoice = $booking->invoice;
        abort_unless($booking->status === BookingStatus::Paid && $invoice !== null && ! $invoice->isVoided(), 404);

        return Inertia::render('Bookings/Invoice', [
            'booking' => BookingResource::make($booking)->resolve(),
            'invoice' => $invoice->details(),
            'isVoided' => false,
            'backUrl' => route('bookings.show', $booking),
            'downloadUrl' => route('bookings.invoice.download', $booking),
        ]);
    }

    public function cancel(Booking $booking, CancelBooking $cancelBooking): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $cancelBooking->handle($booking);

        return to_route('bookings.show', $booking)->with('success', 'Booking dibatalkan.');
    }
}
