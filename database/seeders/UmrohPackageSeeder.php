<?php

namespace Database\Seeders;

use App\Models\Airline;
use App\Models\UmrohPackage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class UmrohPackageSeeder extends Seeder
{
    public const string FIRST_MONTH = '2027-01';

    public const int MONTHS = 12;

    /**
     * Dua keberangkatan per bulan: awal dan pertengahan bulan.
     *
     * @var list<int>
     */
    private const array DEPARTURE_DAYS = [7, 21];

    /**
     * Tingkat hotel: nama hotel contoh dan tambahan harga dari paket bintang 3.
     *
     * @var array<int, array{makkah: string, madinah: string, surcharge: int}>
     */
    private const array HOTEL_TIERS = [
        3 => ['makkah' => 'Hotel Al Massa Ajyad', 'madinah' => 'Hotel Al Mukhtara Golden', 'surcharge' => 0],
        4 => ['makkah' => 'Le Méridien Towers Makkah', 'madinah' => 'Hotel Golden Tulip Al Zahabi', 'surcharge' => 3_500_000],
        5 => ['makkah' => 'Pullman Zamzam Makkah', 'madinah' => 'Anwar Al Madinah Mövenpick', 'surcharge' => 9_000_000],
    ];

    /**
     * @var list<array{days: int, stars: int, airline: string, origin: string}>
     */
    private const array VARIANTS = [
        ['days' => 9, 'stars' => 3, 'airline' => 'SV', 'origin' => 'CGK'],
        ['days' => 12, 'stars' => 4, 'airline' => 'GA', 'origin' => 'CGK'],
        ['days' => 12, 'stars' => 3, 'airline' => 'JT', 'origin' => 'SUB'],
        ['days' => 14, 'stars' => 5, 'airline' => 'SV', 'origin' => 'CGK'],
        ['days' => 10, 'stars' => 4, 'airline' => 'QR', 'origin' => 'SUB'],
        ['days' => 12, 'stars' => 4, 'airline' => 'EK', 'origin' => 'KNO'],
    ];

    /**
     * Seed contoh paket umroh: dua keberangkatan setiap bulan selama satu tahun.
     */
    public function run(): void
    {
        $airlines = Airline::whereIn('code', array_column(self::VARIANTS, 'airline'))->get()->keyBy('code');
        $month = Carbon::parse(self::FIRST_MONTH.'-01');

        foreach (range(0, self::MONTHS - 1) as $monthIndex) {
            foreach (self::DEPARTURE_DAYS as $slot => $day) {
                $variant = self::VARIANTS[($monthIndex * 2 + $slot) % count(self::VARIANTS)];
                $departureDate = $month->copy()->addMonths($monthIndex)->day($day);
                $code = 'UMR-'.$departureDate->format('ymd').'-'.$variant['airline'];

                if (UmrohPackage::where('code', $code)->exists()) {
                    continue;
                }

                $this->createPackage($code, $variant, $departureDate, $airlines[$variant['airline']]);
            }
        }
    }

    /**
     * @param  array{days: int, stars: int, airline: string, origin: string}  $variant
     */
    private function createPackage(string $code, array $variant, Carbon $departureDate, Airline $airline): void
    {
        $hotel = self::HOTEL_TIERS[$variant['stars']];
        $priceQuad = 27_900_000 + ($variant['days'] - 9) * 1_100_000 + $hotel['surcharge'] + self::seasonSurcharge($departureDate);
        $totalSeats = fake()->randomElement([35, 40, 45, 45]);

        UmrohPackage::factory()
            ->for($airline)
            ->state(['duration_days' => $variant['days']])
            ->withDetails()
            ->create([
                'code' => $code,
                'name' => self::packageName($departureDate, $variant['days']),
                'departure_date' => $departureDate,
                'return_date' => $departureDate->copy()->addDays($variant['days'] - 1),
                'departure_airport_code' => $variant['origin'],
                'route' => "{$variant['origin']}-JED // MED-{$variant['origin']}",
                'hotel_makkah' => $hotel['makkah'],
                'hotel_makkah_stars' => $variant['stars'],
                'hotel_madinah' => $hotel['madinah'],
                'hotel_madinah_stars' => $variant['stars'],
                'total_seats' => $totalSeats,
                'booked_seats' => fake()->numberBetween(0, (int) ($totalSeats * 0.7)),
                'price_quad' => $priceQuad,
                'price_triple' => $priceQuad + 2_000_000,
                'price_double' => $priceQuad + 4_500_000,
                'down_payment' => 10_000_000,
                'payment_deadline' => $departureDate->copy()->subDays(30),
            ]);
    }

    private static function packageName(Carbon $departureDate, int $days): string
    {
        return match (true) {
            self::departsInRamadhan($departureDate) => "Umroh Ramadhan {$days} Hari",
            $departureDate->month === 12 => "Umroh Akhir Tahun {$days} Hari",
            default => "Umroh Reguler {$days} Hari",
        };
    }

    private static function seasonSurcharge(Carbon $departureDate): int
    {
        return match (true) {
            self::departsInRamadhan($departureDate) => 6_000_000,
            in_array($departureDate->month, [6, 7, 12], true) => 2_000_000,
            default => 0,
        };
    }

    /**
     * Ramadhan 1448 H diperkirakan 8 Februari – 9 Maret 2027.
     */
    private static function departsInRamadhan(Carbon $departureDate): bool
    {
        return $departureDate->between('2027-02-01', '2027-03-08');
    }
}
