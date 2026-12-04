<?php

namespace Database\Seeders;

use App\Models\Airline;
use Illuminate\Database\Seeder;

class AirlineSeeder extends Seeder
{
    /**
     * Seed the airlines listed in the import template's reference sheet.
     */
    public function run(): void
    {
        $airlines = [
            'SV' => 'Saudia',
            'GA' => 'Garuda Indonesia',
            'JT' => 'Lion Air',
            'ID' => 'Batik Air',
            'QG' => 'Citilink',
            'IU' => 'Super Air Jet',
            'QZ' => 'Indonesia AirAsia',
            'EK' => 'Emirates',
            'QR' => 'Qatar Airways',
            'EY' => 'Etihad Airways',
            'WY' => 'Oman Air',
            'TK' => 'Turkish Airlines',
            'MH' => 'Malaysia Airlines',
            'SQ' => 'Singapore Airlines',
            'TR' => 'Scoot',
            'XY' => 'Flynas',
            'F3' => 'Flyadeal',
            'MS' => 'EgyptAir',
        ];

        foreach ($airlines as $code => $name) {
            Airline::updateOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
