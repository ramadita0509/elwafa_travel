<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SlugBackfillMigrationTest extends TestCase
{
    public function test_existing_products_receive_unique_slugs_during_migration(): void
    {
        $defaultConnection = config('database.default');
        $connection = 'slug_migration_test';

        config([
            "database.connections.{$connection}" => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => $connection,
        ]);
        DB::purge($connection);

        try {
            $schema = Schema::connection($connection);
            $schema->create('airlines', function (Blueprint $table): void {
                $table->id();
                $table->string('code');
            });
            $schema->create('flight_tickets', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('airline_id');
                $table->string('pnr');
            });
            $schema->create('umroh_packages', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('code');
            });

            $airlineId = DB::table('airlines')->insertGetId(['code' => 'SV']);
            DB::table('flight_tickets')->insert([
                ['airline_id' => $airlineId, 'pnr' => 'ABC123'],
                ['airline_id' => $airlineId, 'pnr' => 'ABC123'],
            ]);
            DB::table('umroh_packages')->insert([
                ['name' => 'Paket Umroh', 'code' => 'UMR01'],
                ['name' => 'Paket Umroh', 'code' => 'UMR01'],
            ]);

            $migration = require database_path('migrations/2026_12_05_000225_add_slugs_to_flight_tickets_and_umroh_packages.php');
            $migration->up();

            $this->assertSame(
                ['sv-abc123', 'sv-abc123-2'],
                DB::table('flight_tickets')->orderBy('id')->pluck('slug')->all(),
            );
            $this->assertSame(
                ['paket-umroh-umr01', 'paket-umroh-umr01-2'],
                DB::table('umroh_packages')->orderBy('id')->pluck('slug')->all(),
            );
        } finally {
            config(['database.default' => $defaultConnection]);
            DB::purge($connection);
        }
    }
}
