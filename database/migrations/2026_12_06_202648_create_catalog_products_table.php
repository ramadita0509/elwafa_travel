<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_products', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();
            $table->string('region', 50);
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('airline')->nullable();
            $table->string('badge', 30)->nullable();
            $table->json('highlights')->nullable();
            $table->json('includes')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('min_pax')->default(5);
            $table->unsignedBigInteger('price_per_pax');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_products');
    }
};
