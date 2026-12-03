<?php

namespace Database\Seeders;

use App\Models\Airline;
use App\Models\FlightTicket;
use Illuminate\Database\Seeder;

class FlightTicketSeeder extends Seeder
{
    /**
     * Seed sample group tickets for local development.
     */
    public function run(): void
    {
        $airlines = Airline::whereIn('code', ['SV', 'GA', 'QR', 'WY'])->get();

        foreach ($airlines as $airline) {
            FlightTicket::factory()
                ->count(3)
                ->roundTrip()
                ->for($airline)
                ->sequence(fn ($sequence): array => [
                    'departure_flight_number' => "{$airline->code} ".(800 + $sequence->index),
                    'return_flight_number' => "{$airline->code} ".(900 + $sequence->index),
                ])
                ->create();
        }
    }
}
