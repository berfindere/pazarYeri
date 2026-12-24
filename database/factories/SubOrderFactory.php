<?php

namespace Database\Factories;

use App\Enums\SubOrderStatus;
use App\Models\Order;
use App\Models\Seller;
use App\Models\SubOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubOrder>
 */
class SubOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'seller_id' => Seller::factory(),
            'status' => SubOrderStatus::Pending,
            'subtotal' => fake()->randomFloat(2, 100, 2000),
            'shipping' => 0,
            'commission_amount' => 0,
        ];
    }

    public function delivered(): static
    {
        return $this->state(['status' => SubOrderStatus::Delivered, 'delivered_at' => now()]);
    }
}
