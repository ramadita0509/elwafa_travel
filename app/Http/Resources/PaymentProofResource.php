<?php

namespace App\Http\Resources;

use App\Models\PaymentProof;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PaymentProof
 */
class PaymentProofResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sender_bank' => $this->sender_bank,
            'sender_name' => $this->sender_name,
            'status' => ['value' => $this->status->value, 'label' => $this->status->getLabel()],
            'rejection_reason' => $this->rejection_reason,
            'uploaded_at' => $this->created_at->toIso8601String(),
        ];
    }
}
