<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 300, 5000);

        return [
            'user_id' => User::factory(),
            'coupon_id' => null,
            'order_number' => 'AG'.fake()->unique()->numerify('##########'),
            'address' => [
                'title' => 'Ev',
                'city' => 'İstanbul',
                'district' => 'Kadıköy',
                'full_address' => fake()->streetAddress(),
            ],
            'subtotal' => $subtotal,
            'discount' => 0,
            'shipping' => 0,
            'total' => $subtotal,
            'payment_status' => PaymentStatus::Pending,
        ];
    }

    public function paid(): static
    {
        return $this->state(['payment_status' => PaymentStatus::Paid]);
    }
}
