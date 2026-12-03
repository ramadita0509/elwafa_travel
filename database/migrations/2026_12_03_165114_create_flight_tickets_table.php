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
        Schema::create('flight_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('pnr', 10);
            $table->foreignId('airline_id')->constrained()->restrictOnDelete();
            $table->string('trip_type');
            $table->string('origin_code', 3);
            $table->string('destination_code', 3);
            $table->date('departure_date');
            $table->string('departure_flight_number', 50);
            $table->time('departure_time');
            $table->time('arrival_time');
            $table->string('transit', 50)->nullable();
            $table->date('return_date')->nullable();
            $table->string('return_flight_number', 50)->nullable();
            $table->time('return_departure_time')->nullable();
            $table->time('return_arrival_time')->nullable();
            $table->string('cabin_class')->default('economy');
            $table->unsignedSmallInteger('baggage_kg')->nullable();
            $table->unsignedInteger('total_seats');
            $table->unsignedInteger('booked_seats')->default(0);
            $table->unsignedBigInteger('price_adult');
            $table->unsignedBigInteger('price_child')->nullable();
            $table->unsignedBigInteger('price_infant')->nullable();
            $table->date('payment_deadline')->nullable();
            $table->string('status')->default('active');
            $table->text('notes')->nullable();
            $table->foreignId('import_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['pnr', 'airline_id']);
            $table->index(['status', 'departure_date']);
            $table->index(['origin_code', 'destination_code', 'departure_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flight_tickets');
    }
};
