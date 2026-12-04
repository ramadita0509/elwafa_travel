<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Bookings\CancelBooking;
use App\Actions\Bookings\CreateBooking;
use App\Actions\Bookings\SubmitPaymentProof;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFlightBookingRequest;
use App\Http\Requests\StorePaymentProofRequest;
use App\Http\Requests\StoreUmrohBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class BookingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return BookingResource::collection(
            $request->user()->bookings()->with('bookable.airline')->latest()->paginate(20),
        );
    }

    public function show(Booking $booking): BookingResource
    {
        Gate::authorize('view', $booking);

        return BookingResource::make($this->loadDetails($booking));
    }

    public function storeFlight(StoreFlightBookingRequest $request, FlightTicket $flightTicket, CreateBooking $createBooking): JsonResponse
    {
        $booking = $createBooking->handle($request->user(), $flightTicket, $request->contact(), $request->validated('passengers'));

        return BookingResource::make($this->loadDetails($booking))->response()->setStatusCode(201);
    }

    public function storeUmroh(StoreUmrohBookingRequest $request, UmrohPackage $umrohPackage, CreateBooking $createBooking): JsonResponse
    {
        $booking = $createBooking->handle($request->user(), $umrohPackage, $request->contact(), $request->validated('passengers'), $request->roomType());

        return BookingResource::make($this->loadDetails($booking))->response()->setStatusCode(201);
    }

    public function cancel(Booking $booking, CancelBooking $cancelBooking): BookingResource
    {
        Gate::authorize('cancel', $booking);

        return BookingResource::make($this->loadDetails($cancelBooking->handle($booking)));
    }

    public function storePaymentProof(StorePaymentProofRequest $request, Booking $booking, SubmitPaymentProof $submitPaymentProof): JsonResponse
    {
        $submitPaymentProof->handle($booking, $request->file('receipt'), $request->validated('sender_bank'), $request->validated('sender_name'));

        return BookingResource::make($this->loadDetails($booking->refresh()))->response()->setStatusCode(201);
    }

    private function loadDetails(Booking $booking): Booking
    {
        return $booking->load(['bookable.airline', 'passengers', 'paymentProofs' => fn ($query) => $query->latest()]);
    }
}
