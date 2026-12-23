<?php

namespace Database\Seeders;

use App\Enums\CouponType;
use App\Models\Banner;
use App\Models\Coupon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class MarketingSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::factory()->create(['code' => 'HOSGELDIN10', 'value' => 10]);
        Coupon::factory()->create(['code' => 'INDIRIM50', 'type' => CouponType::Amount, 'value' => 50, 'min_total' => 500]);
        Coupon::factory()->expired()->create(['code' => 'ESKIKUPON']);

        $banners = [
            ['title' => 'Yeni sezon ürünleri geldi', 'image' => 'yeni-sezon', 'category' => 'giyim'],
            ['title' => 'Telefon ve bilgisayarda yeni modeller', 'image' => 'elektronik', 'category' => 'elektronik'],
            ['title' => 'Kampa hazır mısınız?', 'image' => 'kamp', 'category' => 'spor-ve-outdoor'],
        ];

        foreach ($banners as $index => $banner) {
            $path = "banners/{$banner['image']}.webp";
            Storage::disk('public')->put($path, File::get(database_path("seeders/images/{$path}")));

            Banner::factory()->create([
                'title' => $banner['title'],
                'image' => $path,
                'url' => "/kategori/{$banner['category']}",
                'sort' => $index + 1,
            ]);
        }
    }
}
