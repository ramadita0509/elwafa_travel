<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_products', function (Blueprint $table) {
            $table->unsignedBigInteger('original_price')->nullable()->after('price_per_pax');
            $table->unsignedInteger('processing_days')->nullable()->after('original_price');
            $table->string('validity', 50)->nullable()->after('processing_days');
            $table->string('visa_kind', 50)->nullable()->after('validity');
            $table->boolean('needs_appointment')->default(false)->after('visa_kind');
            $table->boolean('needs_physical_passport')->default(false)->after('needs_appointment');
            $table->json('faqs')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('catalog_products', function (Blueprint $table) {
            $table->dropColumn(['original_price', 'processing_days', 'validity', 'visa_kind', 'needs_appointment', 'needs_physical_passport', 'faqs']);
        });
    }
};
