<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * The promo banner carousel was removed; drop its table where an earlier build created it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('promo_banners');
    }

    public function down(): void
    {
        //
    }
};
