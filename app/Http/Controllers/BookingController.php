<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\CancelBooking;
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

    public function cancel(Booking $booking, CancelBooking $cancelBooking): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $cancelBooking->handle($booking);

        return to_route('bookings.show', $booking)->with('success', 'Booking dibatalkan.');
    }
}
