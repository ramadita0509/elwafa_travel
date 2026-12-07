<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Enums\PaymentProofStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\User;
use App\Notifications\BookingPaidInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

/**
 * An admin confirms the transfer arrived: the booking becomes paid and its seats stay taken.
 */
class ApproveBookingPayment
{
    public function __construct(private BookingCustomerNotifier $customerNotifier) {}

    public function handle(Booking $booking, User $admin): Booking
    {
        $paidBooking = DB::transaction(function () use ($booking, $admin): Booking {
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

            $paidAt = now();
            $booking->loadMissing(Booking::productRelations());

            $booking->update([
                'status' => BookingStatus::Paid,
                'paid_at' => $paidAt,
                'verified_by' => $admin->id,
                'invoice_number' => $booking->invoice_number ?? Invoice::generateInvoiceNumber($paidAt),
                'invoice_data' => $booking->invoice_data ?? $booking->initialInvoiceData(),
            ]);

            Invoice::createForBooking($booking, $booking->invoice_data);

            return $booking;
        });

        $this->customerNotifier->notifyInApp(
            $paidBooking,
            'Pembayaran diverifikasi',
            "Pembayaran pesanan {$paidBooking->code} telah diverifikasi lunas. Nomor invoice: {$paidBooking->invoice_number}.",
            "Pembayaran lunas untuk pesanan {$paidBooking->code}",
        );
        $this->sendInvoiceNotification($paidBooking);

        return $paidBooking;
    }

    private function sendInvoiceNotification(Booking $booking): void
    {
        $booking->loadMissing('customer');
        $recipient = $booking->contact_email ?: $booking->customer?->email;

        if ($recipient === null) {
            return;
        }

        rescue(function () use ($booking, $recipient): void {
            if ($booking->customer !== null && strcasecmp($recipient, $booking->customer->email) === 0) {
                $booking->customer->notify(new BookingPaidInvoice($booking));

                return;
            }

            Notification::route('mail', $recipient)->notify(new BookingPaidInvoice($booking));
        });
    }
}
