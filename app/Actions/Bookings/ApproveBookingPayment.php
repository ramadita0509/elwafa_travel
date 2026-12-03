<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Enums\PaymentProofStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * An admin confirms the transfer arrived: the booking becomes paid and its seats stay taken.
 */
class ApproveBookingPayment
{
    public function handle(Booking $booking, User $admin): Booking
    {
        return DB::transaction(function () use ($booking, $admin): Booking {
            $booking = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($booking->status, [BookingStatus::PendingPayment, BookingStatus::WaitingVerification], true)) {
                throw new InvalidArgumentException("Booking {$booking->code} berstatus {$booking->status->getLabel()} dan tidak bisa diverifikasi.");
            }

            $booking->paymentProofs()
                ->where('status', PaymentProofStatus::Pending)
                ->update([
                    'status' => PaymentProofStatus::Approved,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ]);

            $booking->update([
                'status' => BookingStatus::Paid,
                'paid_at' => now(),
                'verified_by' => $admin->id,
            ]);

            return $booking;
        });
    }
}
