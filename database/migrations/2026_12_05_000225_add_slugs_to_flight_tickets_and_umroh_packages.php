<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('flight_tickets', function (Blueprint $table): void {
            $table->string('slug')->nullable()->unique();
        });

        Schema::table('umroh_packages', function (Blueprint $table): void {
            $table->string('slug')->nullable()->unique();
        });

        DB::table('flight_tickets')
            ->join('airlines', 'airlines.id', '=', 'flight_tickets.airline_id')
            ->select('flight_tickets.id', 'flight_tickets.pnr', 'airlines.code as airline_code')
            ->orderBy('flight_tickets.id')
            ->chunkById(100, function (Collection $tickets): void {
                foreach ($tickets as $ticket) {
                    $baseSlug = Str::slug("{$ticket->airline_code}-{$ticket->pnr}");
                    $slug = $baseSlug;
                    $suffix = 2;

                    while (DB::table('flight_tickets')->where('slug', $slug)->exists()) {
                        $slug = "{$baseSlug}-{$suffix}";
                        $suffix++;
                    }

                    DB::table('flight_tickets')
                        ->where('id', $ticket->id)
                        ->update(['slug' => $slug]);
                }
            }, 'flight_tickets.id', 'id');

        DB::table('umroh_packages')
            ->select('id', 'name', 'code')
            ->orderBy('id')
            ->chunkById(100, function (Collection $packages): void {
                foreach ($packages as $package) {
                    $baseSlug = Str::slug("{$package->name}-{$package->code}");
                    $slug = $baseSlug;
                    $suffix = 2;

                    while (DB::table('umroh_packages')->where('slug', $slug)->exists()) {
                        $slug = "{$baseSlug}-{$suffix}";
                        $suffix++;
                    }

                    DB::table('umroh_packages')
                        ->where('id', $package->id)
                        ->update(['slug' => $slug]);
                }
            });

        Schema::table('flight_tickets', function (Blueprint $table): void {
            $table->string('slug')->nullable(false)->change();
        });

        Schema::table('umroh_packages', function (Blueprint $table): void {
            $table->string('slug')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('flight_tickets', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });

        Schema::table('umroh_packages', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
