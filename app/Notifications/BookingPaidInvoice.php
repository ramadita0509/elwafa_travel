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
        $booking = $this->booking->loadMissing(['invoice', ...Booking::productRelations(), 'passengers', 'customer']);
        $formatRupiah = fn (int $amount): string => Number::currency($amount, in: 'IDR', locale: 'id', precision: 0);
        $invoice = $booking->invoiceDetails();

        return (new MailMessage)
            ->subject("Invoice {$booking->invoice_number} - Pembayaran Lunas ({$booking->code})")
            ->markdown('mail.bookings.invoice', [
                'booking' => $booking,
                'invoice' => $invoice,
                'passengers' => $this->passengerSummary($booking),
                'totalPrice' => $formatRupiah(max(0, $invoice['amount'] - $booking->unique_code)),
                'uniqueCode' => $formatRupiah($booking->unique_code),
                'amountDue' => $formatRupiah($invoice['amount']),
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
