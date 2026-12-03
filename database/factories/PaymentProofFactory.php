<?php

namespace Database\Factories;

use App\Enums\PaymentProofStatus;
use App\Models\Booking;
use App\Models\PaymentProof;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentProof>
 */
class PaymentProofFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory()->waitingVerification(),
            'file_path' => 'payment-proofs/'.fake()->uuid().'.jpg',
            'sender_bank' => 'BCA',
            'sender_name' => fake()->name(),
            'status' => PaymentProofStatus::Pending,
        ];
    }
}
