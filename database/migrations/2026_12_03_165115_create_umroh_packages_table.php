<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('umroh_packages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('duration_days');
            $table->date('departure_date');
            $table->date('return_date');
            $table->foreignId('airline_id')->constrained()->restrictOnDelete();
            $table->string('pnr', 10)->nullable();
            $table->string('departure_airport_code', 3);
            $table->string('route')->nullable();
            $table->string('hotel_makkah')->nullable();
            $table->unsignedTinyInteger('hotel_makkah_stars')->nullable();
            $table->string('hotel_madinah')->nullable();
            $table->unsignedTinyInteger('hotel_madinah_stars')->nullable();
            $table->unsignedInteger('total_seats');
            $table->unsignedInteger('booked_seats')->default(0);
            $table->unsignedBigInteger('price_quad');
            $table->unsignedBigInteger('price_triple')->nullable();
            $table->unsignedBigInteger('price_double')->nullable();
            $table->text('includes')->nullable();
            $table->text('excludes')->nullable();
            $table->unsignedBigInteger('down_payment')->nullable();
            $table->date('payment_deadline')->nullable();
            $table->string('status')->default('active');
            $table->text('notes')->nullable();
            $table->foreignId('import_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'departure_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('umroh_packages');
    }
};
