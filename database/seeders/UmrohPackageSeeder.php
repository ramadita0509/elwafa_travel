<?php

namespace Database\Seeders;

use App\Models\Airline;
use App\Models\UmrohPackage;
use Illuminate\Database\Seeder;

class UmrohPackageSeeder extends Seeder
{
    /**
     * Seed sample umroh packages for local development.
     */
    public function run(): void
    {
        UmrohPackage::factory()
            ->count(3)
            ->for(Airline::where('code', 'SV')->firstOrFail())
            ->create();
    }
}
