<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AirlineSeeder::class,
            AirportSeeder::class,
        ]);

        if (app()->isLocal()) {
            User::factory()->create([
                'name' => 'Super Admin',
                'email' => 'admin@elwafa.test',
                'role' => UserRole::SuperAdmin,
            ]);

            $this->call([
                FlightTicketSeeder::class,
                GroupTicketSeeder::class,
                CatalogProductSeeder::class,
            ]);
        }
    }
}
