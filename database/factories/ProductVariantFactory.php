<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => fake()->unique()->bothify('SKU-????-#####'),
            'color' => fake()->randomElement(['Siyah', 'Beyaz', 'Mavi']),
            'size' => null,
            'price' => fake()->randomFloat(2, 100, 5000),
            'discount_price' => null,
            'stock' => fake()->numberBetween(1, 100),
        ];
    }

    public function outOfStock(): static
    {
        return $this->state(['stock' => 0]);
    }
}
