<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'provider' => 'iyzico',
            'transaction_id' => fake()->unique()->uuid(),
            'amount' => fake()->randomFloat(2, 100, 5000),
            'status' => PaymentStatus::Paid,
            'raw_response' => ['status' => 'success'],
        ];
    }
}
