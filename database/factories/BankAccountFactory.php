<?php

namespace Database\Factories;

use App\Models\BankAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankAccount>
 */
class BankAccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bank_name' => fake()->randomElement(['BCA', 'Mandiri', 'BSI', 'BRI']),
            'account_number' => fake()->numerify('##########'),
            'account_name' => fake()->name(),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
