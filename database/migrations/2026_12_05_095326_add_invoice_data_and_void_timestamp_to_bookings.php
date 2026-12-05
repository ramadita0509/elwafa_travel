<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->json('invoice_data')->nullable()->after('invoice_number');
            $table->timestamp('invoice_voided_at')->nullable()->after('invoice_data');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn(['invoice_data', 'invoice_voided_at']);
        });
    }
};
