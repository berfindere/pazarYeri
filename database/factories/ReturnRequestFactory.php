<?php

namespace Database\Factories;

use App\Enums\ReturnStatus;
use App\Models\OrderItem;
use App\Models\ReturnRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReturnRequest>
 */
class ReturnRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_item_id' => OrderItem::factory(),
            'reason' => 'Ürün beklediğim gibi değil.',
            'status' => ReturnStatus::Pending,
            'refund_amount' => fake()->randomFloat(2, 100, 2000),
        ];
    }
}
