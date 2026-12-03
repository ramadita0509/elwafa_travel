<?php

namespace Database\Factories;

use App\Enums\PassengerType;
use App\Models\Booking;
use App\Models\BookingPassenger;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingPassenger>
 */
class BookingPassengerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'type' => PassengerType::Adult,
            'title' => 'Tuan',
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'birth_date' => fake()->dateTimeBetween('-60 years', '-18 years'),
            'nationality' => 'Indonesia',
            'passport_number' => fake()->regexify('[A-C][0-9]{7}'),
            'passport_expiry' => fake()->dateTimeBetween('+1 year', '+5 years'),
        ];
    }
}
