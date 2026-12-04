<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\CreateBooking;
use App\Enums\TicketStatus;
use App\Http\Requests\StoreUmrohBookingRequest;
use App\Http\Resources\UmrohPackageResource;
use App\Models\UmrohPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UmrohBookingController extends Controller
{
    public function create(Request $request, UmrohPackage $umrohPackage): Response|RedirectResponse
    {
        abort_if($umrohPackage->status !== TicketStatus::Active, 404);

        if (! $umrohPackage->isBookable()) {
            return to_route('umroh-packages.show', $umrohPackage)->with('error', 'Paket ini sudah tidak bisa dipesan.');
        }

        $umrohPackage->load(['airline', 'departureAirport']);

        return Inertia::render('UmrohPackages/Book', [
            'umrohPackage' => UmrohPackageResource::make($umrohPackage)->resolve(),
            'contact' => FlightBookingController::contactDefaults($request),
            'selectedRoomType' => $request->query('kamar'),
        ]);
    }

    public function store(StoreUmrohBookingRequest $request, UmrohPackage $umrohPackage, CreateBooking $createBooking): RedirectResponse
    {
        $booking = $createBooking->handle(
            $request->user(),
            $umrohPackage,
            $request->contact(),
            $request->validated('passengers'),
            $request->roomType(),
        );

        return to_route('bookings.show', $booking)->with('success', 'Booking berhasil dibuat. Silakan transfer sesuai nominal di bawah.');
    }
}
