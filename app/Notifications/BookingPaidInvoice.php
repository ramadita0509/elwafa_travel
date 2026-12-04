<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

/**
 * Sends the customer an invoice email once an admin marks their booking as paid.
 */
class BookingPaidInvoice extends Notification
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
        $booking = $this->booking->loadMissing(['bookable.airline', 'passengers', 'customer']);
        $formatRupiah = fn (int $amount): string => Number::currency($amount, in: 'IDR', locale: 'id', precision: 0);

        return (new MailMessage)
            ->subject("Invoice {$booking->invoice_number} - Pembayaran Lunas ({$booking->code})")
            ->markdown('mail.bookings.invoice', [
                'booking' => $booking,
                'passengers' => $this->passengerSummary($booking),
                'totalPrice' => $formatRupiah($booking->total_price),
                'uniqueCode' => $formatRupiah($booking->unique_code),
                'amountDue' => $formatRupiah($booking->amountDue()),
                'invoiceUrl' => route('bookings.invoice', $booking),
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
