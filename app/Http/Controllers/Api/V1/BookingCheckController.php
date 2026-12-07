<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckBookingRequest;
use App\Http\Resources\BookingCheckResource;
use App\Models\Booking;
use Illuminate\Validation\ValidationException;

/**
 * Lets guests look up a booking's status using its code and the WhatsApp number it was booked with.
 */
class BookingCheckController extends Controller
{
    public function __invoke(CheckBookingRequest $request): BookingCheckResource
    {
        $booking = Booking::where('code', $request->normalizedCode())->first();

        if ($booking === null || CheckBookingRequest::normalizePhone($booking->contact_phone) !== $request->normalizedPhone()) {
            throw ValidationException::withMessages([
                'code' => 'Booking tidak ditemukan. Periksa lagi kode booking dan nomor WhatsApp.',
            ]);
        }

        $booking->load(Booking::productRelations());

        return BookingCheckResource::make($booking);
    }
}
