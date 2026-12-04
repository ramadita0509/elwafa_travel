<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Enums\PaymentProofStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * An admin cannot match a transfer receipt: the booking goes back to awaiting payment
 * and the customer gets a fresh window to upload a correct receipt.
 */
class RejectBookingPayment
{
    public const int REUPLOAD_WINDOW_HOURS = 3;

    public function __construct(private BookingCustomerNotifier $customerNotifier) {}

    public function handle(Booking $booking, User $admin, string $reason): Booking
    {
        $rejectedBooking = DB::transaction(function () use ($booking, $admin, $reason): Booking {
            $booking = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if ($booking->status !== BookingStatus::WaitingVerification) {
                throw new InvalidArgumentException("Booking {$booking->code} tidak sedang menunggu verifikasi.");
            }

            $booking->paymentProofs()
                ->where('status', PaymentProofStatus::Pending)
                ->update([
                    'status' => PaymentProofStatus::Rejected,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                    'rejection_reason' => $reason,
                ]);

            $booking->update([
                'status' => BookingStatus::PendingPayment,
                'expires_at' => now()->addHours(self::REUPLOAD_WINDOW_HOURS),
            ]);

            return $booking;
        });

        $this->customerNotifier->notify(
            $rejectedBooking,
            'Bukti transfer ditolak',
            "Bukti transfer untuk pesanan {$rejectedBooking->code} ditolak. Alasan: {$reason}. Silakan unggah ulang bukti yang benar dalam ".self::REUPLOAD_WINDOW_HOURS.' jam.',
            "Bukti transfer pesanan {$rejectedBooking->code} ditolak",
        );

        return $rejectedBooking;
    }
}
