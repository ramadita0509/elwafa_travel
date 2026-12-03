<?php

namespace Database\Seeders;

use App\Models\Airport;
use Illuminate\Database\Seeder;

class AirportSeeder extends Seeder
{
    /**
     * Seed the airports listed in the import template's reference sheet.
     */
    public function run(): void
    {
        $airports = [
            ['CGK', 'Soekarno-Hatta', 'Jakarta'],
            ['HLP', 'Halim Perdanakusuma', 'Jakarta'],
            ['SUB', 'Juanda', 'Surabaya'],
            ['KNO', 'Kualanamu', 'Medan'],
            ['UPG', 'Sultan Hasanuddin', 'Makassar'],
            ['BPN', 'Sultan Aji Muhammad Sulaiman', 'Balikpapan'],
            ['YIA', 'Yogyakarta International', 'Yogyakarta'],
            ['SOC', 'Adi Soemarmo', 'Solo'],
            ['DPS', 'I Gusti Ngurah Rai', 'Denpasar'],
            ['PDG', 'Minangkabau', 'Padang'],
            ['BTH', 'Hang Nadim', 'Batam'],
            ['PLM', 'Sultan Mahmud Badaruddin II', 'Palembang'],
            ['BTJ', 'Sultan Iskandar Muda', 'Banda Aceh'],
            ['LOP', 'Zainuddin Abdul Madjid', 'Lombok'],
            ['JED', 'King Abdulaziz', 'Jeddah'],
            ['MED', 'Prince Mohammad bin Abdulaziz', 'Madinah'],
            ['RUH', 'King Khalid', 'Riyadh'],
            ['KUL', 'Kuala Lumpur International', 'Kuala Lumpur'],
            ['SIN', 'Changi', 'Singapura'],
            ['DXB', 'Dubai International', 'Dubai'],
            ['DOH', 'Hamad International', 'Doha'],
            ['AUH', 'Zayed International', 'Abu Dhabi'],
            ['MCT', 'Muscat International', 'Muscat'],
            ['IST', 'Istanbul', 'Istanbul'],
            ['CAI', 'Cairo International', 'Kairo'],
        ];

        foreach ($airports as [$code, $name, $city]) {
            Airport::updateOrCreate(['code' => $code], ['name' => $name, 'city' => $city]);
        }
    }
}
