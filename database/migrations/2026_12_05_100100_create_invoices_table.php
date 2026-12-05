<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('booking_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('billing_name');
            $table->string('billing_phone', 30)->nullable();
            $table->string('billing_email')->nullable();
            $table->json('items');
            $table->text('notes')->nullable();
            $table->timestamp('issued_at');
            $table->timestamp('voided_at')->nullable();
            $table->timestamps();
        });

        DB::table('bookings')
            ->whereNotNull('invoice_number')
            ->orderBy('id')
            ->chunkById(100, function ($bookings): void {
                foreach ($bookings as $booking) {
                    $data = json_decode($booking->invoice_data ?? '[]', true) ?: [];
                    $amount = (int) ($data['amount'] ?? ($booking->total_price + $booking->unique_code));

                    DB::table('invoices')->insert([
                        'invoice_number' => $booking->invoice_number,
                        'booking_id' => $booking->id,
                        'billing_name' => $data['billing_name'] ?? $booking->contact_name,
                        'billing_phone' => $data['billing_phone'] ?? $booking->contact_phone,
                        'billing_email' => $data['billing_email'] ?? $booking->contact_email,
                        'items' => json_encode([[
                            'description' => $data['description'] ?? '',
                            'quantity' => 1,
                            'unit_price' => max(0, $amount - $booking->unique_code),
                        ]], JSON_THROW_ON_ERROR),
                        'notes' => $data['notes'] ?? null,
                        'issued_at' => $booking->paid_at ?? $booking->created_at,
                        'voided_at' => $booking->invoice_voided_at,
                        'created_at' => $booking->created_at,
                        'updated_at' => $booking->updated_at,
                    ]);
                }
            });
    }

    public function down(): void
    {
        if (DB::table('invoices')->whereNull('booking_id')->exists()) {
            throw new RuntimeException('Standalone invoices exist and cannot be safely removed by rolling back this migration.');
        }

        if (DB::table('invoices')
            ->leftJoin('bookings', 'bookings.id', '=', 'invoices.booking_id')
            ->whereNull('bookings.id')
            ->exists()) {
            throw new RuntimeException('An invoice references a missing booking and cannot be safely restored.');
        }

        DB::table('invoices')
            ->orderBy('id')
            ->chunkById(100, function ($invoices): void {
                foreach ($invoices as $invoice) {
                    $items = json_decode($invoice->items, true, flags: JSON_THROW_ON_ERROR);

                    if (count($items) > 1) {
                        throw new RuntimeException('Multi-item booking invoices cannot be represented by the legacy booking invoice fields.');
                    }
                }
            });

        DB::table('invoices')
            ->orderBy('id')
            ->chunkById(100, function ($invoices): void {
                foreach ($invoices as $invoice) {
                    $items = json_decode($invoice->items, true, flags: JSON_THROW_ON_ERROR);

                    $booking = DB::table('bookings')->find($invoice->booking_id);

                    if ($booking === null) {
                        throw new RuntimeException('An invoice references a missing booking and cannot be safely restored.');
                    }

                    $item = $items[0] ?? ['description' => '', 'quantity' => 0, 'unit_price' => 0];

                    DB::table('bookings')
                        ->where('id', $booking->id)
                        ->update([
                            'invoice_number' => $invoice->invoice_number,
                            'invoice_data' => json_encode([
                                'billing_name' => $invoice->billing_name,
                                'billing_phone' => $invoice->billing_phone,
                                'billing_email' => $invoice->billing_email,
                                'description' => $item['description'],
                                'amount' => ((int) $item['quantity'] * (int) $item['unit_price']) + $booking->unique_code,
                                'notes' => $invoice->notes,
                            ], JSON_THROW_ON_ERROR),
                            'invoice_voided_at' => $invoice->voided_at,
                        ]);
                }
            });

        Schema::dropIfExists('invoices');
    }
};
