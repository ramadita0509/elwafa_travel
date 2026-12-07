<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tiket Group become flight tickets with a region and a minimum group size,
 * so they share the flight search, seat stock and booking flow.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flight_tickets', function (Blueprint $table) {
            $table->string('group_region', 30)->nullable()->index()->after('status');
            $table->unsignedInteger('min_pax')->nullable()->after('group_region');
        });

        DB::table('catalog_products')->where('type', 'group')->delete();

        Schema::table('catalog_products', function (Blueprint $table) {
            $table->dropColumn(['airline', 'flight_legs']);
        });
    }

    public function down(): void
    {
        Schema::table('flight_tickets', function (Blueprint $table) {
            $table->dropColumn(['group_region', 'min_pax']);
        });

        Schema::table('catalog_products', function (Blueprint $table) {
            $table->string('airline')->nullable()->after('subtitle');
            $table->json('flight_legs')->nullable()->after('description');
        });
    }
};
