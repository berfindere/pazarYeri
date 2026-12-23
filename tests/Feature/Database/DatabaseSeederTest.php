<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\SubOrder;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

test('seeder istenen sayıda örnek veri oluşturur', function () {
    Storage::fake('public');

    $this->seed(DatabaseSeeder::class);

    expect(User::role('admin')->count())->toBe(1)
        ->and(User::role('seller')->count())->toBe(5)
        ->and(User::role('customer')->count())->toBe(20)
        ->and(Seller::count())->toBe(5)
        ->and(Category::count())->toBe(15)
        ->and(Product::count())->toBe(100)
        ->and(Product::doesntHave('variants')->count())->toBe(0);

    // Ana sipariş tutarı, alt siparişlerin toplamına eşit olmalıdır.
    Order::query()->withSum('subOrders', 'subtotal')->withSum('subOrders', 'shipping')->get()
        ->each(fn (Order $order) => expect(round($order->sub_orders_sum_subtotal + $order->sub_orders_sum_shipping, 2))->toEqual((float) $order->total));

    expect(SubOrder::count())->toBeGreaterThan(Order::count());
});
