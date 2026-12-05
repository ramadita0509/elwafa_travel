<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\FlightTicket;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'EWF-'.fake()->unique()->regexify('[A-Z0-9]{6}'),
            'bookable_type' => 'flight_ticket',
            'bookable_id' => FlightTicket::factory(),
            'contact_name' => fake()->name(),
            'contact_phone' => fake()->numerify('08##########'),
            'contact_email' => fake()->safeEmail(),
            'adult_count' => 1,
            'child_count' => 0,
            'infant_count' => 0,
            'total_price' => 14_500_000,
            'unique_code' => fake()->numberBetween(1, 999),
            'status' => BookingStatus::PendingPayment,
            'expires_at' => now()->addHours(3),
        ];
    }

    /**
     * An unpaid booking whose payment window has already closed.
     */
    public function overdue(): static
    {
        return $this->state(['expires_at' => now()->subMinute()]);
    }

    public function waitingVerification(): static
    {
        return $this->state(['status' => BookingStatus::WaitingVerification]);
    }

    public function paid(): static
    {
        return $this->state([
            'status' => BookingStatus::Paid,
            'paid_at' => now(),
            'expires_at' => null,
            'invoice_number' => 'INV-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
        ])->afterCreating(function (Booking $booking): void {
            $booking->loadMissing('bookable.airline');
            Invoice::createForBooking(
                $booking,
                $booking->invoice_data ?? $booking->initialInvoiceData(),
            );
        });
    }
}
