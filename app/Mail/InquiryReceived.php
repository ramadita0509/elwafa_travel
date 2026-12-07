<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InquiryReceived extends Mailable
{
    public function __construct(public Inquiry $inquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Permintaan baru: {$this->inquiry->destination} ({$this->inquiry->pax} pax)",
            replyTo: $this->inquiry->email ? [$this->inquiry->email] : [],
        );
    }

    public function content(): Content
    {
        $digits = preg_replace('/\D+/', '', $this->inquiry->phone);
        $digits = preg_replace('/^0/', '62', $digits);

        return new Content(
            markdown: 'emails.inquiry-received',
            with: [
                'whatsappUrl' => $digits ? "https://wa.me/{$digits}" : null,
            ],
        );
    }
}
