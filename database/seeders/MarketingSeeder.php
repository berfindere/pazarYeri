<?php

namespace Database\Seeders;

use App\Enums\CouponType;
use App\Models\Banner;
use App\Models\Coupon;
use Illuminate\Database\Seeder;

class MarketingSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::factory()->create(['code' => 'HOSGELDIN10', 'value' => 10]);
        Coupon::factory()->create(['code' => 'INDIRIM50', 'type' => CouponType::Amount, 'value' => 50, 'min_total' => 500]);
        Coupon::factory()->expired()->create(['code' => 'ESKIKUPON']);

        foreach (['Yeni Sezon Ürünleri', 'Elektronikte Fırsatlar', 'Kamp Zamanı'] as $sort => $title) {
            Banner::factory()->create(['title' => $title, 'sort' => $sort + 1]);
        }
    }
}
