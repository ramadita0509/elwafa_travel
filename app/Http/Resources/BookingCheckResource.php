<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Non-PII summary returned when a guest checks a booking with its code and WhatsApp number.
 *
 * @mixin Booking
 */
class BookingCheckResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'status' => ['value' => $this->status->value, 'label' => $this->status->getLabel()],
            'product' => $this->productSummary(),
            'passenger_count' => $this->adult_count + $this->child_count + $this->infant_count,
            'room_type' => $this->room_type?->getLabel(),
            'amount_due' => $this->amountDue(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
        ];
    }
}
