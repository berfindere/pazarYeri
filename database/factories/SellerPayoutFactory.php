<?php

namespace Database\Factories;

use App\Models\Seller;
use App\Models\SellerPayout;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SellerPayout>
 */
class SellerPayoutFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $gross = fake()->numberBetween(1000, 50000);
        $commission = round($gross * 0.10, 2);

        return [
            'seller_id' => Seller::factory(),
            'period' => now()->format('Y-m'),
            'gross' => $gross,
            'commission' => $commission,
            'net' => $gross - $commission,
            'paid_at' => null,
        ];
    }
}
