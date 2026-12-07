<?php

namespace Database\Factories;

use App\Enums\CatalogProductType;
use App\Models\CatalogProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CatalogProduct>
 */
class CatalogProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => CatalogProductType::PaketLa,
            'region' => 'mesir',
            'title' => fake()->unique()->sentence(3),
            'subtitle' => fake()->sentence(),
            'highlights' => ['6 hari', 'Hotel bintang 4'],
            'includes' => ['Hotel', 'Bus AC'],
            'min_pax' => 5,
            'price_per_pax' => 8_000_000,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
