<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingCustomerUpdate extends Notification
{
    use Queueable;

    public function __construct(
        public Booking $booking,
        public string $title,
        public string $message,
        public string $subject,
        private string $channel = 'database',
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return [$this->channel];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject)
            ->greeting("Halo {$this->booking->contact_name},")
            ->line($this->message)
            ->action('Lihat detail pesanan', route('bookings.show', $this->booking));
    }

    /**
     * @return array{title: string, message: string, url: string, booking_code: string}
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => route('bookings.show', $this->booking),
            'booking_code' => $this->booking->code,
        ];
    }
}
