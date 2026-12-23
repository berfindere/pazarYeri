<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('seeder istenen sayıda örnek veri oluşturur', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::role('admin')->count())->toBe(1)
        ->and(User::role('seller')->count())->toBe(5)
        ->and(User::role('customer')->count())->toBe(20)
        ->and(Seller::count())->toBe(5)
        ->and(Category::count())->toBe(15)
        ->and(Product::count())->toBe(100)
        ->and(Product::doesntHave('variants')->count())->toBe(0);
});
