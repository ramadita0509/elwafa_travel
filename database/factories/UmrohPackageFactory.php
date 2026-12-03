<?php

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Models\Airline;
use App\Models\UmrohPackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UmrohPackage>
 */
class UmrohPackageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $departureDate = fake()->dateTimeBetween('+1 month', '+6 months');

        return [
            'code' => 'UMR-'.fake()->unique()->numerify('####'),
            'name' => 'Umroh Reguler '.fake()->numberBetween(9, 15).' Hari',
            'duration_days' => 12,
            'departure_date' => $departureDate,
            'return_date' => (clone $departureDate)->modify('+11 days'),
            'airline_id' => Airline::factory(),
            'departure_airport_code' => 'CGK',
            'route' => 'CGK-JED // MED-CGK',
            'hotel_makkah' => 'Hotel Makkah',
            'hotel_makkah_stars' => 4,
            'hotel_madinah' => 'Hotel Madinah',
            'hotel_madinah_stars' => 4,
            'total_seats' => 45,
            'price_quad' => 32_500_000,
            'price_triple' => 34_500_000,
            'price_double' => 37_000_000,
            'status' => TicketStatus::Active,
        ];
    }
}
