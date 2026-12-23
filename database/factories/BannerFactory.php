<?php

namespace Database\Factories;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Büyük İndirim',
            'image' => 'banners/ornek.jpg',
            'url' => '/',
            'sort' => 0,
            'is_active' => true,
        ];
    }
}
