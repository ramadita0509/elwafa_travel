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

    /**
     * Paket lengkap dengan deskripsi, fasilitas dan itinerary contoh untuk data lokal.
     */
    public function withDetails(): static
    {
        return $this->state(fn (array $attributes): array => [
            'description' => "Program umroh reguler {$attributes['duration_days']} hari dengan penerbangan langsung, hotel dekat Masjidil Haram dan Masjid Nabawi, serta bimbingan ibadah oleh muthawwif berpengalaman sejak manasik di tanah air hingga kembali.",
            'includes' => 'Tiket pesawat PP kelas ekonomi; Visa umroh; Hotel sesuai paket; Makan 3x sehari menu Indonesia; Bus AC selama di Saudi; Muthawwif & tour leader; Manasik umroh 2x; Ziarah Makkah & Madinah; Air zam-zam 5 liter; Perlengkapan umroh (koper, ihram/mukena, seragam)',
            'excludes' => 'Paspor & vaksin meningitis; Kelebihan bagasi; Pengeluaran pribadi; Biaya upgrade kamar',
            'itinerary' => self::standardItinerary($attributes['duration_days']),
        ]);
    }

    /**
     * Itinerary umum rute Jeddah (Makkah dahulu) lalu pulang dari Madinah.
     *
     * @return list<array{title: string, description: string}>
     */
    public static function standardItinerary(int $days): array
    {
        $makkahDays = [
            ['title' => 'Ibadah mandiri di Masjidil Haram', 'description' => 'Memperbanyak thawaf sunnah, shalat berjamaah dan tilawah di Masjidil Haram.'],
            ['title' => 'City tour Makkah', 'description' => 'Ziarah Jabal Tsur, Jabal Rahmah, Padang Arafah, Muzdalifah dan Mina.'],
            ['title' => 'Umroh kedua', 'description' => "Miqat di Ji'ranah atau Tan'im, dilanjutkan thawaf, sa'i dan tahallul."],
        ];
        $madinahDays = [
            ['title' => 'Ziarah Raudhah & Makam Rasulullah', 'description' => 'Shalat di Raudhah sesuai jadwal tasreh dan ziarah makam Rasulullah SAW.'],
            ['title' => 'City tour Madinah', 'description' => 'Ziarah Masjid Quba, Jabal Uhud, Masjid Qiblatain dan kebun kurma.'],
        ];

        $middle = max(0, $days - 5);
        $makkahCount = (int) ceil($middle * 0.6);
        $madinahCount = $middle - $makkahCount;

        $fill = fn (array $pool, int $count, string $fallback): array => collect(range(0, max(0, $count - 1)))
            ->take($count)
            ->map(fn (int $index): array => $pool[$index] ?? ['title' => $fallback, 'description' => 'Ibadah mandiri dan shalat berjamaah lima waktu.'])
            ->all();

        return array_slice([
            ['title' => 'Berangkat dari tanah air', 'description' => 'Berkumpul di bandara, pemeriksaan dokumen dan penerbangan menuju Jeddah.'],
            ['title' => 'Tiba di Jeddah, menuju Makkah & umroh pertama', 'description' => "Perjalanan ke hotel Makkah, istirahat lalu melaksanakan umroh: thawaf, sa'i dan tahallul bersama muthawwif."],
            ...$fill($makkahDays, $makkahCount, 'Ibadah mandiri di Masjidil Haram'),
            ['title' => "Thawaf wada' & perjalanan ke Madinah", 'description' => 'Thawaf perpisahan, lalu perjalanan darat atau kereta cepat menuju Madinah.'],
            ...$fill($madinahDays, $madinahCount, 'Ibadah mandiri di Masjid Nabawi'),
            ['title' => 'Menuju bandara Madinah', 'description' => 'Shalat terakhir di Masjid Nabawi, check out hotel dan penerbangan pulang.'],
            ['title' => 'Tiba di tanah air', 'description' => 'Tiba di bandara keberangkatan. Alhamdulillah, semoga menjadi umroh yang mabrur.'],
        ], 0, $days);
    }
}
