<?php

namespace App\Http\Resources;

use App\Models\BookingPassenger;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BookingPassenger
 */
class BookingPassengerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => ['value' => $this->type->value, 'label' => $this->type->getLabel()],
            'full_name' => $this->fullName(),
            'birth_date' => $this->birth_date?->toDateString(),
            'passport_number' => $this->passport_number,
            'passport_expiry' => $this->passport_expiry?->toDateString(),
        ];
    }
}
