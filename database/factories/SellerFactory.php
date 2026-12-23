<?php

namespace Database\Factories;

use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Seller>
 */
class SellerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'user_id' => User::factory(),
            'store_name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1000, 99999),
            'tax_number' => fake()->numerify('##########'),
            'iban' => 'TR'.fake()->numerify(str_repeat('#', 24)),
            'status' => SellerStatus::Approved,
            'commission_rate' => null,
        ];
    }

    /**
     * Mağaza sahibine her zaman satıcı rolü verilir.
     */
    public function configure(): static
    {
        return $this->afterCreating(fn (Seller $seller) => $seller->user->assignRole(UserRole::Seller));
    }

    public function pending(): static
    {
        return $this->state(['status' => SellerStatus::Pending]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => SellerStatus::Rejected]);
    }
}
