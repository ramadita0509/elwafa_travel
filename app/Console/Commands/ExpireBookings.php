<?php

namespace App\Console\Commands;

use App\Actions\Bookings\CancelBooking;
use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('bookings:expire')]
#[Description('Expire unpaid bookings whose payment window has closed and release their seats')]
class ExpireBookings extends Command
{
    public function handle(CancelBooking $cancel): int
    {
        $expired = 0;

        Booking::query()
            ->where('status', BookingStatus::PendingPayment)
            ->where('expires_at', '<=', now())
            ->eachById(function (Booking $booking) use ($cancel, &$expired): void {
                DB::transaction(function () use ($booking, $cancel, &$expired): void {
                    $booking = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

                    // A receipt may have arrived since the query ran.
                    if ($booking->status !== BookingStatus::PendingPayment || $booking->expires_at->isFuture()) {
                        return;
                    }

                    $cancel->handle($booking, BookingStatus::Expired);
                    $expired++;
                });
            });

        $this->info("{$expired} booking kedaluwarsa.");

        return self::SUCCESS;
    }
}
