<?php

namespace App\Http\Resources;

use App\Models\Booking;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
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
            'status' => ['value' => $this->status->value, 'label' => $this->status->getLabel()],
            'product' => $this->productSummary(),
            'contact_name' => $this->contact_name,
            'contact_phone' => $this->contact_phone,
            'contact_email' => $this->contact_email,
            'adult_count' => $this->adult_count,
            'child_count' => $this->child_count,
            'infant_count' => $this->infant_count,
            'room_type' => $this->room_type?->getLabel(),
            'total_price' => $this->total_price,
            'unique_code' => $this->unique_code,
            'amount_due' => $this->amountDue(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'accepts_payment_proof' => $this->acceptsPaymentProof(),
            'can_cancel' => $request->user()?->can('cancel', $this->resource) ?? false,
            'passengers' => $this->whenLoaded('passengers', fn (): array => BookingPassengerResource::collection($this->passengers)->resolve($request)),
            'payment_proofs' => $this->whenLoaded('paymentProofs', fn (): array => PaymentProofResource::collection($this->paymentProofs)->resolve($request)),
        ];
    }

    /**
     * @return array{type: string, id: int, title: string, subtitle: string, departure_date: string|null}|null
     */
    private function productSummary(): ?array
    {
        $product = $this->bookable;

        return match (true) {
            $product instanceof FlightTicket => [
                'type' => 'flight_ticket',
                'id' => $product->id,
                'title' => "{$product->airline->name} · {$product->routeLabel()}",
                'subtitle' => "{$product->departure_flight_number} · {$product->trip_type->getLabel()}",
                'departure_date' => $product->departure_date->toDateString(),
            ],
            $product instanceof UmrohPackage => [
                'type' => 'umroh_package',
                'id' => $product->id,
                'title' => $product->name,
                'subtitle' => "{$product->duration_days} hari · {$product->airline->name}",
                'departure_date' => $product->departure_date->toDateString(),
            ],
            default => null,
        };
    }
}
