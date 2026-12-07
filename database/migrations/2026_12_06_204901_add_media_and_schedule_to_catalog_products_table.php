<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_products', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('badge');
            $table->json('flight_legs')->nullable()->after('description');
            $table->json('itinerary')->nullable()->after('flight_legs');
        });
    }

    public function down(): void
    {
        Schema::table('catalog_products', function (Blueprint $table) {
            $table->dropColumn(['image_path', 'flight_legs', 'itinerary']);
        });
    }
};
