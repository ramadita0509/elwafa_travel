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
            ->with('bookable.airline')
            ->latest()
            ->paginate(10);

        return Inertia::render('Bookings/Index', [
            'bookings' => BookingResource::collection($bookings),
        ]);
    }

    public function show(Booking $booking): Response
    {
        Gate::authorize('view', $booking);

        $booking->load(['bookable.airline', 'passengers', 'paymentProofs' => fn ($query) => $query->latest()]);

        return Inertia::render('Bookings/Show', [
            'booking' => BookingResource::make($booking)->resolve(),
            'bankAccounts' => BankAccountResource::collection(BankAccount::active()->get())->resolve(),
        ]);
    }

    public function invoice(Booking $booking): Response
    {
        Gate::authorize('view', $booking);

        return $this->renderInvoice(
            $booking,
            route('bookings.show', $booking),
            route('bookings.invoice.download', $booking),
        );
    }

    public function adminInvoice(Booking $booking): Response
    {
        Gate::forUser(request()->user('admin'))->authorize('view', $booking);

        return $this->renderInvoice(
            $booking,
            route('filament.admin.resources.bookings.index'),
            route('admin.invoices.download', $booking),
        );
    }

    private function renderInvoice(Booking $booking, string $backUrl, string $downloadUrl): Response
    {
        abort_unless($booking->status === BookingStatus::Paid, 404);

        $booking->load(['bookable.airline', 'passengers']);

        return Inertia::render('Bookings/Invoice', [
            'booking' => BookingResource::make($booking)->resolve(),
            'backUrl' => $backUrl,
            'downloadUrl' => $downloadUrl,
        ]);
    }

    public function cancel(Booking $booking, CancelBooking $cancelBooking): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $cancelBooking->handle($booking);

        return to_route('bookings.show', $booking)->with('success', 'Booking dibatalkan.');
    }
}
