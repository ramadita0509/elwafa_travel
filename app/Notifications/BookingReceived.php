<?php

namespace App\Notifications;

use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

/**
 * Tells the admins a customer has just booked, so they can watch for the transfer.
 */
class BookingReceived extends Notification
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking->loadMissing(['bookable', 'customer']);

        return (new MailMessage)
            ->subject("Pesanan baru {$booking->code} - {$booking->productLabel()}")
            ->markdown('mail.bookings.received', [
                'booking' => $booking,
                'passengers' => $this->passengerSummary($booking),
                'amountDue' => Number::currency($booking->amountDue(), in: 'IDR', locale: 'id', precision: 0),
                'adminUrl' => BookingResource::getUrl('view', ['record' => $booking], panel: 'admin'),
            ]);
    }

    private function passengerSummary(Booking $booking): string
    {
        return collect([
            'dewasa' => $booking->adult_count,
            'anak' => $booking->child_count,
            'bayi' => $booking->infant_count,
        ])
            ->filter()
            ->map(fn (int $count, string $label): string => "{$count} {$label}")
            ->implode(', ');
    }
}
