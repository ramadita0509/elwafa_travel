<?php

namespace App\Actions\Inquiries;

use App\Mail\InquiryReceived;
use App\Models\Inquiry;
use Illuminate\Support\Facades\Mail;

/**
 * Stores a quote request and emails it to the sales inbox when one is configured.
 */
class SubmitInquiry
{
    /**
     * @param  array{type: string, destination: string, name: string, phone: string, email?: string|null, pax: int, travel_date?: string|null, message?: string|null}  $data
     */
    public function handle(array $data): Inquiry
    {
        $inquiry = Inquiry::create($data);

        if ($to = config('mail.inquiry_to')) {
            Mail::to($to)->send(new InquiryReceived($inquiry));
        }

        return $inquiry;
    }
}
