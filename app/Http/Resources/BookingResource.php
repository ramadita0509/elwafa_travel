<?php

namespace App\Http\Resources;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'invoice_number' => $this->invoice_number,
            'invoice_voided_at' => $this->invoice_voided_at?->toIso8601String(),
            'invoice_available' => $this->status === BookingStatus::Paid && $this->invoice_number !== null && $this->invoice_voided_at === null,
            'status' => ['value' => $this->status->value, 'label' => $this->status->getLabel()],
            'product' => $this->productSummary(),
            'contact_name' => $this->contact_name,
            'contact_phone' => $this->contact_phone,
            'contact_email' => $this->contact_email,
            'adult_count' => $this->adult_count,
            'child_count' => $this->child_count,
            'infant_count' => $this->infant_count,
            'total_price' => $this->total_price,
            'unique_code' => $this->unique_code,
            'amount_due' => $this->amountDue(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'pnr' => $this->pnrForCustomer(),
            'created_at' => $this->created_at->toIso8601String(),
            'accepts_payment_proof' => $this->acceptsPaymentProof(),
            'can_cancel' => $request->user()?->can('cancel', $this->resource) ?? false,
            'passengers' => $this->whenLoaded('passengers', fn (): array => BookingPassengerResource::collection($this->passengers)->resolve($request)),
            'payment_proofs' => $this->whenLoaded('paymentProofs', fn (): array => PaymentProofResource::collection($this->paymentProofs)->resolve($request)),
        ];
    }
}
