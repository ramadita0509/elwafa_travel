<?php

namespace Database\Seeders;

use App\Enums\TripType;
use App\Models\Airline;
use App\Models\FlightTicket;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Sample Tiket Group: group seat flights per region, departing over the next six months.
 */
class GroupTicketSeeder extends Seeder
{
    public const int MONTHS_AHEAD = 6;

    /**
     * Per region: flights per month and carriers as [airline, transit hub, destinations, base fare, departure, arrival, return departure, return arrival].
     *
     * @var array<string, array{per_month: int, carriers: list<array{string, ?string, list<string>, int, string, string, string, string}>}>
     */
    private const array REGIONS = [
        'asia' => ['per_month' => 14, 'carriers' => [
            ['MH', null, ['KUL'], 2_450_000, '09:40', '12:40', '15:10', '16:10'],
            ['SQ', null, ['SIN'], 2_650_000, '08:00', '10:50', '17:45', '18:30'],
            ['TR', null, ['SIN'], 1_850_000, '06:05', '08:55', '21:20', '22:05'],
            ['QZ', null, ['KUL'], 1_650_000, '07:10', '10:05', '18:40', '19:35'],
            ['QR', null, ['DOH'], 8_900_000, '19:05', '00:15', '02:20', '15:30'],
            ['EK', null, ['DXB'], 9_400_000, '17:45', '23:05', '03:30', '15:10'],
            ['EY', null, ['AUH'], 8_700_000, '18:30', '23:50', '02:10', '14:55'],
            ['TK', null, ['IST'], 12_600_000, '21:20', '06:00', '01:40', '17:20'],
        ]],
        'afrika' => ['per_month' => 8, 'carriers' => [
            ['MS', 'BKK', ['CAI'], 11_900_000, '23:55', '08:30', '22:40', '20:15'],
            ['QR', 'DOH', ['CAI'], 12_800_000, '19:05', '06:10', '08:35', '14:20'],
            ['EK', 'DXB', ['CAI'], 13_100_000, '17:45', '04:40', '09:50', '15:05'],
            ['TK', 'IST', ['CAI'], 13_600_000, '21:20', '09:55', '14:05', '20:15'],
        ]],
        'umroh' => ['per_month' => 16, 'carriers' => [
            ['SV', null, ['JED', 'MED'], 13_900_000, '11:40', '17:20', '18:30', '08:25'],
            ['GA', null, ['JED', 'MED'], 15_200_000, '09:10', '15:00', '16:40', '06:30'],
            ['JT', null, ['JED', 'MED'], 11_400_000, '07:00', '13:15', '15:30', '07:10'],
            ['QR', 'DOH', ['JED', 'MED'], 12_750_000, '18:10', '03:55', '05:20', '08:05'],
            ['EK', 'DXB', ['JED', 'MED'], 13_200_000, '17:45', '05:30', '09:50', '23:55'],
            ['MH', 'KUL', ['JED', 'MED'], 11_150_000, '06:25', '15:45', '17:30', '08:50'],
            ['EY', 'AUH', ['JED'], 12_900_000, '18:30', '07:10', '10:20', '23:30'],
            ['WY', 'MCT', ['JED', 'MED'], 12_400_000, '17:30', '23:10', '01:15', '15:40'],
        ]],
    ];

    /** @var list<string> */
    private const array ORIGINS = ['CGK', 'CGK', 'CGK', 'SUB', 'SUB', 'KNO', 'UPG', 'DPS', 'YIA', 'BPN'];

    public function run(): void
    {
        $airlines = Airline::all()->keyBy('code');
        $start = today()->addDays(3);
        $end = today()->addMonths(self::MONTHS_AHEAD);

        foreach (self::REGIONS as $region => $config) {
            $flightCount = $config['per_month'] * self::MONTHS_AHEAD;

            foreach (range(1, $flightCount) as $index) {
                [$code, $hub, $destinations, $fare, $departure, $arrival, $returnDeparture, $returnArrival] = $config['carriers'][$index % count($config['carriers'])];

                if (! $airlines->has($code)) {
                    continue;
                }

                $departureDate = Carbon::createFromTimestamp(fake()->numberBetween($start->timestamp, $end->timestamp))->startOfDay();
                $isRoundTrip = fake()->boolean(80);
                $totalSeats = fake()->randomElement([30, 40, 45, 60, 90, 120, 150]);
                $priceAdult = (int) (round($fare * fake()->randomFloat(2, 0.92, 1.12) / 50_000) * 50_000);

                $minPax = fake()->randomElement(array_filter([5, 10, 10, 30, 50], fn (int $pax): bool => $pax <= $totalSeats / 2));

                FlightTicket::factory()->for($airlines[$code])->create([
                    'group_region' => $region,
                    'min_pax' => $minPax,
                    'trip_type' => $isRoundTrip ? TripType::RoundTrip : TripType::OneWay,
                    'origin_code' => fake()->randomElement(self::ORIGINS),
                    'destination_code' => fake()->randomElement($destinations),
                    'transit' => $hub,
                    'departure_date' => $departureDate,
                    'departure_flight_number' => "{$code} ".fake()->numberBetween(100, 899),
                    'departure_time' => $departure,
                    'arrival_time' => $arrival,
                    'return_date' => $isRoundTrip ? $departureDate->copy()->addDays(fake()->randomElement([5, 7, 9, 10, 12, 14])) : null,
                    'return_flight_number' => $isRoundTrip ? "{$code} ".fake()->numberBetween(100, 899) : null,
                    'return_departure_time' => $isRoundTrip ? $returnDeparture : null,
                    'return_arrival_time' => $isRoundTrip ? $returnArrival : null,
                    'baggage_kg' => $region === 'umroh' ? fake()->randomElement([40, 45, 46]) : fake()->randomElement([20, 23, 30]),
                    'total_seats' => $totalSeats,
                    'booked_seats' => fake()->numberBetween(0, $totalSeats - $minPax),
                    'price_adult' => $priceAdult,
                    'price_child' => null,
                    'payment_deadline' => $departureDate->copy()->subDays(31)->max(today()->addDay()),
                ]);
            }
        }
    }
}
