<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\CreateBooking;
use App\Enums\TicketStatus;
use App\Http\Requests\StoreFlightBookingRequest;
use App\Http\Resources\FlightTicketResource;
use App\Models\FlightTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FlightBookingController extends Controller
{
    public function create(Request $request, FlightTicket $flightTicket): Response|RedirectResponse
    {
        abort_if($flightTicket->status !== TicketStatus::Active, 404);

        if (! $flightTicket->isBookable()) {
            return to_route('flight-tickets.show', $flightTicket)->with('error', 'Tiket ini sudah tidak bisa dipesan.');
        }

        $flightTicket->load(['airline', 'originAirport', 'destinationAirport']);

        return Inertia::render('FlightTickets/Book', [
            'ticket' => FlightTicketResource::make($flightTicket)->resolve(),
            'contact' => self::contactDefaults($request),
        ]);
    }

    public function store(StoreFlightBookingRequest $request, FlightTicket $flightTicket, CreateBooking $createBooking): RedirectResponse
    {
        $booking = $createBooking->handle(
            $request->user(),
            $flightTicket,
            $request->contact(),
            $request->validated('passengers'),
        );

        return to_route('bookings.show', $booking)->with('success', 'Booking berhasil dibuat. Silakan transfer sesuai nominal di bawah.');
    }

    /**
     * @return array{contact_name: string, contact_phone: string|null, contact_email: string}
     */
    public static function contactDefaults(Request $request): array
    {
        return [
            'contact_name' => $request->user()->name,
            'contact_phone' => $request->user()->phone,
            'contact_email' => $request->user()->email,
        ];
    }
}
