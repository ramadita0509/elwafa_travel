<?php

namespace App\Actions\Bookings;

use App\Models\Booking;
use App\Notifications\BookingCustomerUpdate;
use Illuminate\Support\Facades\Notification;

class BookingCustomerNotifier
{
    public function notify(
        Booking $booking,
        string $title,
        string $message,
        string $subject,
        ?string $emailRecipient = null,
    ): void {
        $booking->loadMissing('customer');

        $this->notifyInApp($booking, $title, $message, $subject);

        $recipient = $emailRecipient ?: $booking->contact_email ?: $booking->customer?->email;

        if ($recipient !== null) {
            rescue(fn () => Notification::route('mail', $recipient)->notify(
                new BookingCustomerUpdate($booking, $title, $message, $subject, 'mail'),
            ));
        }
    }

    public function notifyInApp(Booking $booking, string $title, string $message, string $subject): void
    {
        $booking->loadMissing('customer');

        if ($booking->customer === null) {
            return;
        }

        $booking->customer->notify(new BookingCustomerUpdate($booking, $title, $message, $subject));
    }
}
