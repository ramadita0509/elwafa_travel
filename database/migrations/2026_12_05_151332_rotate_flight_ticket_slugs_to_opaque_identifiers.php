<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('flight_tickets')
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function (Collection $tickets): void {
                foreach ($tickets as $ticket) {
                    $slug = (string) Str::uuid();

                    while (DB::table('flight_tickets')->where('slug', $slug)->exists()) {
                        $slug = (string) Str::uuid();
                    }

                    DB::table('flight_tickets')
                        ->where('id', $ticket->id)
                        ->update(['slug' => $slug]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep opaque slugs; restoring the previous values would expose PNRs again.
    }
};
