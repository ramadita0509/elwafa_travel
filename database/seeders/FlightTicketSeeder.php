<?php

namespace Database\Seeders;

use App\Enums\TripType;
use App\Models\Airline;
use App\Models\FlightTicket;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class FlightTicketSeeder extends Seeder
{
    public const int FLIGHTS_PER_MONTH = 20;

    public const string FIRST_MONTH = '2027-01';

    public const string LAST_MONTH = '2027-12';

    /**
     * Maskapai contoh: hub transit (null = langsung), jam terbang, harga dasar dan bandara asal.
     *
     * @var array<string, array{hub: ?string, times: array{string, string, string, string}, price: int, origins: list<string>, destinations: list<string>}>
     */
    private const array CARRIERS = [
        'SV' => ['hub' => null, 'times' => ['11:35', '17:05', '19:30', '09:15'], 'price' => 14_500_000, 'origins' => ['CGK', 'SUB', 'KNO', 'UPG'], 'destinations' => ['JED', 'MED']],
        'GA' => ['hub' => null, 'times' => ['09:40', '15:30', '18:20', '08:10'], 'price' => 15_200_000, 'origins' => ['CGK', 'SUB', 'KNO', 'UPG', 'SOC'], 'destinations' => ['JED', 'MED']],
        'JT' => ['hub' => null, 'times' => ['07:15', '12:55', '15:10', '05:20'], 'price' => 12_400_000, 'origins' => ['CGK', 'SUB', 'UPG', 'KNO', 'BTJ'], 'destinations' => ['JED', 'MED']],
        'QR' => ['hub' => 'DOH', 'times' => ['19:05', '06:50', '08:35', '22:40'], 'price' => 13_400_000, 'origins' => ['CGK', 'SUB', 'DPS'], 'destinations' => ['JED', 'MED']],
        'EK' => ['hub' => 'DXB', 'times' => ['17:45', '05:30', '09:50', '23:55'], 'price' => 13_900_000, 'origins' => ['CGK', 'SUB', 'DPS'], 'destinations' => ['JED', 'MED']],
        'EY' => ['hub' => 'AUH', 'times' => ['18:30', '07:10', '10:20', '23:30'], 'price' => 13_200_000, 'origins' => ['CGK'], 'destinations' => ['JED']],
        'WY' => ['hub' => 'MCT', 'times' => ['17:30', '23:10', '01:15', '15:40'], 'price' => 12_900_000, 'origins' => ['CGK'], 'destinations' => ['JED', 'MED']],
        'TK' => ['hub' => 'IST', 'times' => ['21:20', '12:40', '14:05', '20:15'], 'price' => 15_800_000, 'origins' => ['CGK'], 'destinations' => ['JED', 'MED']],
        'MH' => ['hub' => 'KUL', 'times' => ['06:25', '15:45', '17:30', '08:50'], 'price' => 11_600_000, 'origins' => ['CGK', 'SUB', 'KNO', 'UPG'], 'destinations' => ['JED', 'MED']],
        'SQ' => ['hub' => 'SIN', 'times' => ['08:00', '19:20', '21:45', '13:30'], 'price' => 13_100_000, 'origins' => ['CGK', 'SUB'], 'destinations' => ['JED']],
    ];

    /**
     * Seed contoh jadwal tiket grup: 20 penerbangan per bulan dari berbagai maskapai.
     */
    public function run(): void
    {
        $airlines = Airline::whereIn('code', array_keys(self::CARRIERS))->get()->keyBy('code');
        $month = Carbon::parse(self::FIRST_MONTH.'-01');
        $lastMonth = Carbon::parse(self::LAST_MONTH.'-01');

        while ($month->lte($lastMonth)) {
            foreach (range(1, self::FLIGHTS_PER_MONTH) as $index) {
                $code = array_keys(self::CARRIERS)[($index - 1) % count(self::CARRIERS)];
                $this->createFlight($airlines[$code], self::CARRIERS[$code], $month->copy()->day(fake()->numberBetween(1, $month->daysInMonth)));
            }

            $month->addMonth();
        }
    }

    /**
     * @param  array{hub: ?string, times: array{string, string, string, string}, price: int, origins: list<string>, destinations: list<string>}  $carrier
     */
    private function createFlight(Airline $airline, array $carrier, Carbon $departureDate): void
    {
        $isRoundTrip = fake()->boolean(75);
        $priceAdult = (int) (round($carrier['price'] * self::seasonFactor($departureDate) * fake()->randomFloat(2, 0.95, 1.08) / 50_000) * 50_000);
        $totalSeats = fake()->randomElement([20, 25, 30, 35, 40, 45]);
        [$departureTime, $arrivalTime, $returnDepartureTime, $returnArrivalTime] = $carrier['times'];

        FlightTicket::factory()->for($airline)->create([
            'trip_type' => $isRoundTrip ? TripType::RoundTrip : TripType::OneWay,
            'origin_code' => fake()->randomElement($carrier['origins']),
            'destination_code' => fake()->randomElement($carrier['destinations']),
            'transit' => $carrier['hub'],
            'departure_date' => $departureDate,
            'departure_flight_number' => "{$airline->code} ".fake()->numberBetween(100, 899),
            'departure_time' => $departureTime,
            'arrival_time' => $arrivalTime,
            'return_date' => $isRoundTrip ? $departureDate->copy()->addDays(fake()->randomElement([9, 10, 12, 13, 14, 16, 20])) : null,
            'return_flight_number' => $isRoundTrip ? "{$airline->code} ".fake()->numberBetween(100, 899) : null,
            'return_departure_time' => $isRoundTrip ? $returnDepartureTime : null,
            'return_arrival_time' => $isRoundTrip ? $returnArrivalTime : null,
            'baggage_kg' => fake()->randomElement([23, 30, 30, 40]),
            'total_seats' => $totalSeats,
            'booked_seats' => fake()->numberBetween(0, (int) ($totalSeats * 0.6)),
            'price_adult' => $priceAdult,
            'price_child' => fake()->boolean(60) ? (int) (round($priceAdult * 0.9 / 50_000) * 50_000) : null,
            'payment_deadline' => $departureDate->copy()->subDays(21),
        ]);
    }

    /**
     * Musim ramai (Ramadhan, libur sekolah, akhir tahun) lebih mahal.
     */
    private static function seasonFactor(Carbon $date): float
    {
        return match ($date->month) {
            2, 3 => 1.2,
            6, 7, 12 => 1.1,
            default => 1.0,
        };
    }
}
