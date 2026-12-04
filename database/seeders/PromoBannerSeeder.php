<?php

namespace Database\Seeders;

use App\Models\PromoBanner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Sample promo banners until the admin uploads real ones.
 */
class PromoBannerSeeder extends Seeder
{
    /**
     * @var list<array{file: string, title: string, link: string}>
     */
    private const array SAMPLES = [
        ['file' => 'umroh-cairo.svg', 'title' => 'Tiket Umroh + Cairo 2027 / 1448H', 'link' => '/paket-umroh'],
        ['file' => 'tiket-jeddah.svg', 'title' => 'Tiket grup Jeddah & Madinah', 'link' => '/tiket-pesawat'],
        ['file' => 'bayar-transfer.svg', 'title' => 'Bayar cukup via transfer bank', 'link' => '/#cara-pesan'],
        ['file' => 'tiket-istanbul.svg', 'title' => 'Tiket grup ke Istanbul', 'link' => '/tiket-pesawat'],
    ];

    public function run(): void
    {
        foreach (self::SAMPLES as $index => $sample) {
            $path = 'promo-banners/sample-'.$sample['file'];
            Storage::disk('public')->put($path, File::get(database_path('seeders/promo-banners/'.$sample['file'])));

            PromoBanner::updateOrCreate(['image_path' => $path], [
                'title' => $sample['title'],
                'link_url' => $sample['link'],
                'is_active' => true,
                'sort_order' => $index,
            ]);
        }
    }
}
