<?php

namespace Database\Factories;

use App\Enums\CabinClass;
use App\Enums\TicketStatus;
use App\Enums\TripType;
use App\Models\Airline;
use App\Models\FlightTicket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FlightTicket>
 */
class FlightTicketFactory extends Factory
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
            'pnr' => fake()->unique()->regexify('[A-Z0-9]{6}'),
            'airline_id' => Airline::factory(),
            'trip_type' => TripType::OneWay,
            'origin_code' => 'CGK',
            'destination_code' => 'JED',
            'departure_date' => $departureDate,
            'departure_flight_number' => 'SV '.fake()->numberBetween(100, 999),
            'departure_time' => '17:30',
            'arrival_time' => '23:10',
            'cabin_class' => CabinClass::Economy,
            'baggage_kg' => 30,
            'total_seats' => 40,
            'price_adult' => 14_500_000,
            'status' => TicketStatus::Active,
        ];
    }

    public function roundTrip(): static
    {
        return $this->state(fn (array $attributes): array => [
            'trip_type' => TripType::RoundTrip,
            'return_date' => (clone $attributes['departure_date'])->modify('+14 days'),
            'return_flight_number' => 'SV '.fake()->numberBetween(100, 999),
            'return_departure_time' => '01:15',
            'return_arrival_time' => '15:40',
        ]);
    }

    public function departed(): static
    {
        return $this->state(['departure_date' => now()->subDay()]);
    }

    public function soldOut(): static
    {
        return $this->state(fn (array $attributes): array => ['booked_seats' => $attributes['total_seats']]);
    }

    public function inactive(): static
    {
        return $this->state(['status' => TicketStatus::Inactive]);
    }
}
