<?php

namespace Database\Factories;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_number' => 'INV-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'billing_name' => fake()->name(),
            'billing_phone' => fake()->numerify('08##########'),
            'billing_email' => fake()->safeEmail(),
            'items' => [[
                'description' => fake()->sentence(4),
                'quantity' => 1,
                'unit_price' => 1_000_000,
            ]],
            'issued_at' => now(),
        ];
    }

    public function voided(): static
    {
        return $this->state(['voided_at' => now()]);
    }
}
