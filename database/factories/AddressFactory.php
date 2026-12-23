<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->randomElement(['Ev', 'İş', 'Yazlık']),
            'city' => 'İstanbul',
            'district' => fake()->randomElement(['Kadıköy', 'Beşiktaş', 'Üsküdar', 'Şişli', 'Bakırköy']),
            'full_address' => fake()->streetAddress(),
            'is_default' => false,
        ];
    }

    public function default(): static
    {
        return $this->state(['is_default' => true]);
    }
}
