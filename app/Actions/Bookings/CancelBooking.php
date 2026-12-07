<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\FlightTicket;
use Illuminate\Support\Facades\DB;

/**
 * Cancel or expire a booking and give its seats back to the ticket or package.
 */
class CancelBooking
{
    public function handle(Booking $booking, BookingStatus $finalStatus = BookingStatus::Cancelled): Booking
    {
        return DB::transaction(function () use ($booking, $finalStatus): Booking {
            $booking = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if (! $booking->status->holdsSeats()) {
                return $booking;
            }

            $product = $booking->bookable()->lockForUpdate()->first();

            if ($product instanceof FlightTicket) {
                $product->forceFill([
                    'booked_seats' => max(0, $product->booked_seats - $booking->seatCount()),
                ])->save();
            }

            $booking->update(['status' => $finalStatus]);

            return $booking;
        });
    }
}
