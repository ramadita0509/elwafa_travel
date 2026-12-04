<?php

namespace App\Notifications;

use App\Filament\Resources\Bookings\BookingResource;
use App\Models\PaymentProof;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

class PaymentProofSubmitted extends Notification
{
    use Queueable;

    public function __construct(public PaymentProof $paymentProof) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $paymentProof = $this->paymentProof->loadMissing('booking');
        $booking = $paymentProof->booking;

        return (new MailMessage)
            ->subject("Bukti transfer baru untuk pesanan {$booking->code}")
            ->greeting('Ada bukti transfer baru yang perlu diverifikasi.')
            ->line("Pelanggan: {$paymentProof->sender_name}")
            ->line("Bank pengirim: {$paymentProof->sender_bank}")
            ->line('Kode booking: '.$booking->code)
            ->line('Jumlah tagihan: '.Number::currency($booking->amountDue(), in: 'IDR', locale: 'id', precision: 0))
            ->action('Periksa bukti transfer', BookingResource::getUrl('view', ['record' => $booking], panel: 'admin'));
    }
}
