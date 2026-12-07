<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Umroh packages are no longer sold: remove their bookings, the room type column and the packages table.
 * Invoices of removed bookings are kept (their booking_id becomes null) as financial records.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('bookings')->where('bookable_type', 'umroh_package')->delete();

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn('room_type');
        });

        Schema::dropIfExists('umroh_packages');
    }

    /**
     * Deleted packages and bookings cannot be restored; only the room type column comes back.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('room_type')->nullable();
        });
    }
};
