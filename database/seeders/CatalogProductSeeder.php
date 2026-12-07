<?php

namespace Database\Seeders;

use App\Enums\CatalogProductType;
use App\Models\CatalogProduct;
use Illuminate\Database\Seeder;

/**
 * Sample Paket LA and Visa products the admin can edit or replace.
 */
class CatalogProductSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([...$this->paketLa(), ...$this->visa()] as $index => $product) {
            CatalogProduct::query()->updateOrCreate(
                ['type' => $product['type'], 'title' => $product['title']],
                [...$product, 'sort_order' => $index],
            );
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function paketLa(): array
    {
        return array_map(fn (array $item): array => [
            'type' => CatalogProductType::PaketLa,
            'region' => $item[0],
            'title' => $item[1],
            'subtitle' => $item[2],
            'highlights' => [$item[3], "Hotel bintang {$item[4]}", 'Min. '.$item[5].' pax'],
            'includes' => $item[6],
            'description' => $item[8]."\n\nHarga belum termasuk tiket pesawat internasional, visa (kecuali disebutkan), tipping guide & driver, serta pengeluaran pribadi. Program dapat menyesuaikan jadwal penerbangan rombongan.",
            'itinerary' => array_map(fn (array $day): array => ['title' => $day[0], 'description' => $day[1], 'meals' => $day[2]], $item[9]),
            'min_pax' => $item[5],
            'price_per_pax' => $item[7],
        ], [
            ['mesir', 'Cairo & Alexandria Explorer', 'Piramida Giza, Sungai Nil, Benteng Qaitbay', '6 hari', 4, 10, ['Hotel bintang 4 (sekamar berdua)', 'Bus AC & sopir', 'Tour leader berbahasa Indonesia', 'Tiket masuk objek wisata', 'Makan 3x sehari', 'Air mineral'], 8_900_000,
                'Land arrangement 6 hari menjelajahi dua kota bersejarah Mesir. Rombongan mengunjungi Piramida Giza dan Sphinx, menyusuri Sungai Nil dengan dinner cruise, berziarah ke Masjid Al-Azhar dan Benteng Salahuddin, lalu menikmati pesisir Mediterania di Alexandria.',
                [['Tiba di Kairo', 'Penjemputan di Bandara Internasional Kairo, makan malam, lalu check-in hotel dan istirahat.', 'Malam'],
                    ['Giza & Sungai Nil', 'Piramida Giza dan Sphinx, Museum Agung Mesir (GEM), sore belanja papyrus, malam Nile dinner cruise.', 'Pagi, Siang, Malam'],
                    ['Kairo Islami', 'Benteng Salahuddin & Masjid Muhammad Ali, Masjid Al-Azhar, Universitas Al-Azhar, dan pasar Khan El Khalili.', 'Pagi, Siang, Malam'],
                    ['Alexandria', 'Perjalanan ke Alexandria: Benteng Qaitbay, Perpustakaan Alexandria, Masjid Abu Abbas Al-Mursi, dan Montaza Palace.', 'Pagi, Siang, Malam'],
                    ['Kembali ke Kairo', 'Kembali ke Kairo, mampir Wadi Natrun, sore bebas belanja di City Stars Mall.', 'Pagi, Siang, Malam'],
                    ['Kepulangan', 'Sarapan, check-out hotel, dan transfer ke bandara untuk penerbangan pulang.', 'Pagi']]],
            ['mesir', 'Mesir & Sinai Heritage', 'Kairo, Bukit Tursina, St. Catherine', '8 hari', 4, 30, ['Hotel bintang 4', 'Bus AC & sopir', 'Muthawif', 'Tiket masuk objek wisata', 'Makan 3x sehari'], 12_400_000,
                'Perjalanan napak tilas para nabi di Mesir dan Semenanjung Sinai. Selain kota Kairo, rombongan menyeberangi Terusan Suez, mendaki Jabal Musa (Bukit Tursina) untuk menyaksikan matahari terbit, dan mengunjungi Uyun Musa.',
                [['Tiba di Kairo', 'Penjemputan di bandara, makan malam, check-in hotel.', 'Malam'],
                    ['Giza', 'Piramida Giza, Sphinx, dan Museum Agung Mesir.', 'Pagi, Siang, Malam'],
                    ['Kairo Islami', 'Benteng Salahuddin, Masjid Al-Azhar, Masjid Sayyidah Zainab, dan Khan El Khalili.', 'Pagi, Siang, Malam'],
                    ['Menuju Sinai', 'Melintasi Terowongan Ahmed Hamdi di bawah Terusan Suez, singgah di Uyun Musa, lanjut ke St. Catherine.', 'Pagi, Siang, Malam'],
                    ['Jabal Musa', 'Dini hari mendaki Jabal Musa untuk melihat matahari terbit, lalu mengunjungi Biara St. Catherine.', 'Pagi, Siang, Malam'],
                    ['Kembali ke Kairo', 'Perjalanan kembali ke Kairo, malam Nile dinner cruise.', 'Pagi, Siang, Malam'],
                    ['Hari bebas', 'Acara bebas atau tur opsional ke Alexandria.', 'Pagi, Malam'],
                    ['Kepulangan', 'Check-out dan transfer ke bandara.', 'Pagi']]],
            ['turki', 'Istanbul – Bursa – Cappadocia', 'Hagia Sophia, Blue Mosque, Hot Air Balloon view', '9 hari', 4, 10, ['Hotel bintang 4 & cave hotel 1 malam', 'Bus AC & sopir', 'Guide lokal berbahasa Indonesia', 'Tiket masuk objek wisata', 'Makan 3x sehari (halal)'], 14_500_000,
                'Paket klasik Turki selama 9 hari: sejarah Utsmaniyah di Istanbul dan Bursa, panorama Pamukkale, hingga lanskap batu Cappadocia. Termasuk satu malam di cave hotel dan waktu khusus untuk melihat balon udara saat matahari terbit.',
                [['Tiba di Istanbul', 'Penjemputan di Bandara Istanbul, makan malam, check-in hotel.', 'Malam'],
                    ['Istanbul Old City', 'Hagia Sophia, Blue Mosque, Hippodrome, Topkapi Palace, dan Grand Bazaar.', 'Pagi, Siang, Malam'],
                    ['Bosphorus', 'Bosphorus cruise, Masjid Eyup Sultan, Galata Tower, dan Taksim.', 'Pagi, Siang, Malam'],
                    ['Bursa', 'Perjalanan ke Bursa: Ulu Camii, Green Mosque, dan Uludağ.', 'Pagi, Siang, Malam'],
                    ['Pamukkale', 'Kolam travertine Pamukkale dan reruntuhan Hierapolis.', 'Pagi, Siang, Malam'],
                    ['Konya', 'Museum Mevlana Rumi dan perjalanan menuju Cappadocia. Menginap di cave hotel.', 'Pagi, Siang, Malam'],
                    ['Cappadocia', 'Melihat balon udara saat sunrise, Göreme Open Air Museum, Kota bawah tanah Kaymakli, Uchisar.', 'Pagi, Siang, Malam'],
                    ['Kembali ke Istanbul', 'Penerbangan domestik ke Istanbul, belanja di Istiklal Street.', 'Pagi, Malam'],
                    ['Kepulangan', 'Check-out dan transfer ke bandara.', 'Pagi']]],
            ['turki', 'Turki Halal Tour Hemat', 'Istanbul, Pamukkale, Kusadasi', '7 hari', 3, 30, ['Hotel bintang 3', 'Bus AC & sopir', 'Guide lokal', 'Makan 2x sehari (halal)'], 10_900_000,
                'Pilihan hemat untuk rombongan besar yang ingin mengenal Turki dalam 7 hari. Fokus pada Istanbul, kota pantai Kusadasi, dan Pamukkale dengan hotel bintang 3 yang nyaman.',
                [['Tiba di Istanbul', 'Penjemputan di bandara dan check-in hotel.', 'Malam'],
                    ['Istanbul', 'Blue Mosque, Hagia Sophia, Hippodrome, dan Grand Bazaar.', 'Pagi, Malam'],
                    ['Canakkale', 'Perjalanan ke Canakkale dan kota kuno Troy.', 'Pagi, Malam'],
                    ['Kusadasi', 'Kota kuno Efesus dan Rumah Bunda Maria, sore pantai Kusadasi.', 'Pagi, Malam'],
                    ['Pamukkale', 'Kolam travertine dan Hierapolis.', 'Pagi, Malam'],
                    ['Kembali ke Istanbul', 'Penerbangan domestik ke Istanbul, acara bebas.', 'Pagi'],
                    ['Kepulangan', 'Check-out dan transfer ke bandara.', 'Pagi']]],
            ['abu-dhabi-dubai', 'Dubai City & Desert Safari', 'Burj Khalifa, Dubai Mall, Safari gurun', '5 hari', 4, 5, ['Hotel bintang 4', 'Transport & sopir', 'Desert safari + BBQ dinner', 'Tiket Burj Khalifa lt. 124', 'Visa UAE'], 7_800_000,
                'Paket singkat 5 hari menikmati ikon-ikon Dubai: naik ke Burj Khalifa, Dubai Mall dan Dubai Fountain, kawasan tua Al Fahidi, hingga petualangan desert safari dengan makan malam BBQ di tengah gurun. Visa UAE sudah termasuk.',
                [['Tiba di Dubai', 'Penjemputan di bandara, check-in hotel, malam Dubai Fountain.', 'Malam'],
                    ['Dubai City Tour', 'Jumeirah Mosque, Burj Al Arab photo stop, Palm Jumeirah, Dubai Frame, dan naik Burj Khalifa.', 'Pagi, Malam'],
                    ['Old Dubai & Desert Safari', 'Al Fahidi, naik abra menyeberangi Dubai Creek, Gold & Spice Souk; sore desert safari dan BBQ dinner.', 'Pagi, Malam'],
                    ['Hari belanja', 'Dubai Mall, Mall of the Emirates, atau Global Village (musiman).', 'Pagi'],
                    ['Kepulangan', 'Check-out dan transfer ke bandara.', 'Pagi']]],
            ['abu-dhabi-dubai', 'Abu Dhabi – Dubai Combo', 'Masjid Sheikh Zayed, Louvre AD, Miracle Garden', '6 hari', 5, 10, ['Hotel bintang 5', 'Transport & sopir', 'Tiket masuk objek wisata', 'Makan 2x sehari', 'Visa UAE'], 11_200_000,
                'Kombinasi dua emirat dengan hotel bintang 5. Rombongan mengunjungi Masjid Agung Sheikh Zayed dan Louvre Abu Dhabi, lalu melanjutkan ke Dubai untuk Miracle Garden, Burj Khalifa, dan desert safari.',
                [['Tiba di Abu Dhabi', 'Penjemputan di bandara dan check-in hotel.', 'Malam'],
                    ['Abu Dhabi', 'Masjid Agung Sheikh Zayed, Qasr Al Watan, Louvre Abu Dhabi, Corniche.', 'Pagi, Malam'],
                    ['Menuju Dubai', 'Ferrari World photo stop, lanjut ke Dubai, malam Dubai Marina.', 'Pagi, Malam'],
                    ['Dubai', 'Miracle Garden, Dubai Frame, Burj Khalifa, Dubai Mall.', 'Pagi, Malam'],
                    ['Desert Safari', 'Pagi bebas, sore desert safari dan BBQ dinner.', 'Pagi, Malam'],
                    ['Kepulangan', 'Check-out dan transfer ke bandara.', 'Pagi']]],
            ['doha', 'Doha Stopover Package', 'Souq Waqif, The Pearl, Museum of Islamic Art', '3 hari', 4, 5, ['Hotel bintang 4', 'City tour', 'Transfer bandara', 'Makan pagi'], 4_600_000,
                'Paket transit 3 hari yang cocok dipadukan dengan perjalanan umroh atau Eropa via Doha. Rombongan menikmati Corniche, Museum of Islamic Art, Souq Waqif, dan kawasan mewah The Pearl.',
                [['Tiba di Doha', 'Penjemputan di Hamad International Airport, check-in hotel, malam Souq Waqif.', 'Malam'],
                    ['Doha City Tour', 'Corniche, Museum of Islamic Art, Katara Cultural Village, The Pearl-Qatar, dan Lusail.', 'Pagi'],
                    ['Kepulangan', 'Check-out dan transfer ke bandara.', 'Pagi']]],
            ['doha', 'Qatar Desert & City', 'Inland Sea, Katara Village, Lusail', '4 hari', 5, 10, ['Hotel bintang 5', 'Desert safari 4x4', 'Makan 2x sehari', 'Transfer bandara'], 6_900_000,
                'Empat hari di Qatar dengan hotel bintang 5: city tour Doha, Stadion Lusail, dan petualangan 4x4 di gurun hingga Khor Al Adaid (Inland Sea), tempat gurun bertemu laut.',
                [['Tiba di Doha', 'Penjemputan di bandara dan check-in hotel.', 'Malam'],
                    ['Doha City Tour', 'Museum of Islamic Art, National Museum of Qatar, Souq Waqif.', 'Pagi, Malam'],
                    ['Desert Safari', 'Safari 4x4 ke Inland Sea, sandboarding, naik unta; malam Lusail Boulevard.', 'Pagi, Malam'],
                    ['Kepulangan', 'Check-out dan transfer ke bandara.', 'Pagi']]],
            ['asia', 'Malaysia – Singapura Muslim Trip', 'KL, Putrajaya, Genting, Marina Bay', '5 hari', 3, 10, ['Hotel bintang 3', 'Bus AC & sopir', 'Guide', 'Makan halal 3x sehari'], 5_400_000,
                'Paket ramah keluarga muslim mengunjungi dua negara dalam 5 hari: Kuala Lumpur, Putrajaya, Genting Highlands, lalu lanjut ke Singapura lewat jalur darat. Semua makan di restoran halal.',
                [['Tiba di Kuala Lumpur', 'Penjemputan di KLIA, Menara Kembar Petronas, check-in hotel.', 'Siang, Malam'],
                    ['Putrajaya & Genting', 'Masjid Putra, Istana Negara photo stop, Batu Caves, lalu Genting Highlands dengan cable car.', 'Pagi, Siang, Malam'],
                    ['Menuju Singapura', 'Perjalanan darat ke Singapura via Johor Bahru, malam Marina Bay.', 'Pagi, Siang, Malam'],
                    ['Singapore City Tour', 'Merlion Park, Gardens by the Bay, Masjid Sultan, Kampong Glam, dan Bugis Street.', 'Pagi, Siang, Malam'],
                    ['Kepulangan', 'Check-out dan transfer ke Bandara Changi.', 'Pagi']]],
            ['asia', 'Korea Winter Halal Tour', 'Seoul, Nami Island, Everland', '7 hari', 4, 30, ['Hotel bintang 4', 'Bus AC & sopir', 'Guide berbahasa Indonesia', 'Makan halal 3x sehari', 'Tiket ski resort'], 13_800_000,
                'Paket musim dingin Korea selama 7 hari dengan makanan halal: Seoul, Nami Island, bermain salju di ski resort, Everland, dan belanja di Myeongdong.',
                [['Tiba di Seoul', 'Penjemputan di Incheon, makan malam, check-in hotel.', 'Malam'],
                    ['Nami Island', 'Nami Island dan Petite France.', 'Pagi, Siang, Malam'],
                    ['Ski Resort', 'Bermain salju dan ski di Vivaldi Park atau Elysian Gangchon.', 'Pagi, Siang, Malam'],
                    ['Seoul City Tour', 'Istana Gyeongbokgung dengan hanbok, Bukchon Hanok Village, Masjid Itaewon.', 'Pagi, Siang, Malam'],
                    ['Everland', 'Seharian di taman bermain Everland.', 'Pagi, Malam'],
                    ['Belanja', 'N Seoul Tower, Myeongdong, dan Dongdaemun.', 'Pagi, Siang, Malam'],
                    ['Kepulangan', 'Check-out dan transfer ke Bandara Incheon.', 'Pagi']]],
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function visa(): array
    {
        $electronic = ['Dubai', 'Umroh', 'Turki'];
        $processingDays = ['China' => 5, 'Jepang' => 7, 'Dubai' => 4, 'Korea Selatan' => 10, 'Schengen' => 15, 'Amerika' => 60, 'Umroh' => 3, 'Turki' => 2];
        $faqs = fn (string $country): array => [
            ['question' => "Berapa lama proses Visa {$country}?", 'answer' => 'Estimasi waktu proses dihitung sejak dokumen lengkap diterima. Waktu akhir ditentukan oleh kedutaan / otoritas negara tujuan.'],
            ['question' => 'Apakah harus memiliki rekening bank pribadi?', 'answer' => 'Ya, rekening koran pribadi 3 bulan terakhir dibutuhkan sebagai bukti kemampuan finansial selama perjalanan.'],
            ['question' => 'Bagaimana jika visa ditolak?', 'answer' => 'Biaya kedutaan tidak dapat dikembalikan. Biaya layanan kami dikembalikan sesuai kebijakan pengembalian dana yang berlaku.'],
            ['question' => 'Apakah bisa diurus untuk rombongan?', 'answer' => 'Bisa. Cukup satu PIC yang mengumpulkan dokumen seluruh anggota rombongan, admin kami membantu pengecekan satu per satu.'],
        ];

        return array_map(fn (array $item): array => [
            'type' => CatalogProductType::Visa,
            'region' => (string) str($item[0])->slug(),
            'badge' => $item[1],
            'title' => "Visa {$item[0]}",
            'subtitle' => $item[2],
            'highlights' => [],
            'includes' => $item[6],
            'description' => "Layanan pengurusan Visa {$item[0]} ({$item[2]}) untuk perorangan maupun rombongan. Tim kami memeriksa kelengkapan dokumen, mengisi formulir, dan mengajukan ke kedutaan hingga visa terbit.",
            'min_pax' => $item[5],
            'price_per_pax' => $item[7],
            'original_price' => (int) round($item[7] * 1.04, -3),
            'processing_days' => $processingDays[$item[0]] ?? 7,
            'validity' => $item[4],
            'visa_kind' => in_array($item[0], $electronic, true) ? 'Visa elektronik' : 'Visa kertas/stiker',
            'needs_appointment' => ! in_array($item[0], $electronic, true),
            'needs_physical_passport' => ! in_array($item[0], $electronic, true),
            'faqs' => $faqs($item[0]),
        ], [
            ['China', 'Recommended', 'Visa Turis Single Entry', '4–5 hari kerja', '90 hari', 5, ['Paspor min. 6 bulan', 'Pas foto latar putih', 'Rekening koran 3 bulan', 'Tiket & hotel'], 1_850_000],
            ['Jepang', 'Best Price', 'Visa Turis / Visa Waiver', '5–7 hari kerja', '15 hari', 5, ['Paspor elektronik', 'Itinerary', 'Rekening koran 3 bulan'], 1_520_000],
            ['Dubai', 'New', 'Visa Turis UAE 30 hari', '3–4 hari kerja', '30 hari', 5, ['Scan paspor', 'Pas foto latar putih'], 870_000],
            ['Korea Selatan', 'Promo', 'Visa Turis C-3-9', '7–10 hari kerja', '90 hari', 5, ['Paspor min. 6 bulan', 'Rekening koran 3 bulan', 'Surat keterangan kerja'], 1_935_000],
            ['Schengen', 'New', 'Visa Turis Eropa', '10–15 hari kerja', 'Sesuai jadwal', 10, ['Paspor min. 6 bulan', 'Asuransi perjalanan', 'Rekening koran', 'Surat sponsor'], 3_350_000],
            ['Amerika', 'Best Deal', 'Visa B1/B2 (termasuk jadwal interview)', '± 1–2 bulan', 'Hingga 5 tahun', 10, ['Paspor min. 6 bulan', 'Form DS-160', 'Rekening koran', 'Interview kedutaan'], 4_300_000],
            ['Umroh', null, 'Visa Umroh (multiple entry)', '1–3 hari kerja', '1 tahun', 5, ['Paspor min. 6 bulan', 'Pas foto latar putih', 'Tiket PP'], 2_850_000],
            ['Turki', null, 'e-Visa Turis', '1–2 hari kerja', '180 hari', 5, ['Paspor min. 6 bulan', 'Visa Schengen/US/UK aktif atau tiket & hotel'], 950_000],
        ]);
    }
}
