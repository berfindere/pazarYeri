<?php

use App\Enums\SellerStatus;
use App\Models\Address;
use App\Models\Banner;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\Seller;
use App\Models\SellerPayout;
use App\Models\SubOrder;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

test('her modelin factory\'si kayıt oluşturur', function (string $model) {
    expect($model::factory()->create()->exists)->toBeTrue();
})->with([
    Address::class, Banner::class, CartItem::class, Coupon::class, OrderItem::class,
    Payment::class, ProductVariant::class, ReturnRequest::class, Review::class, SellerPayout::class,
]);

test('kategoriler ağaç yapısındadır', function () {
    $parent = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $parent->id]);

    expect($parent->children->sole()->is($child))->toBeTrue()
        ->and($child->parent->is($parent))->toBeTrue();
});

test('bir sipariş satıcı başına alt siparişlere ayrılır', function () {
    $order = Order::factory()->create();
    $subOrders = SubOrder::factory()->count(2)->for($order)->has(OrderItem::factory()->count(2), 'items')->create();

    expect($order->subOrders)->toHaveCount(2)
        ->and($order->items)->toHaveCount(4)
        ->and($subOrders->pluck('seller_id')->unique())->toHaveCount(2);
});

test('aynı siparişte bir satıcının ikinci alt siparişi olamaz', function () {
    $subOrder = SubOrder::factory()->create();

    SubOrder::factory()->create([
        'order_id' => $subOrder->order_id,
        'seller_id' => $subOrder->seller_id,
    ]);
})->throws(UniqueConstraintViolationException::class);

test('ürün fiyatı ve adı değişince eski sipariş kalemi değişmez', function () {
    $variant = ProductVariant::factory()->create(['price' => 100]);
    $item = OrderItem::factory()->create([
        'variant_id' => $variant->id,
        'product_name' => 'Eski Ad',
        'price' => 100,
    ]);

    $variant->update(['price' => 250]);
    $variant->product->update(['name' => 'Yeni Ad']);

    expect($item->refresh()->price)->toBe('100.00')
        ->and($item->product_name)->toBe('Eski Ad');
});

test('favoriler çoka-çok ilişkidir', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();

    $user->favorites()->attach($product);

    expect($user->favorites->sole()->is($product))->toBeTrue()
        ->and($product->favoritedBy->sole()->is($user))->toBeTrue();
});

test('satıcı kendi onay durumunu toplu atamayla değiştiremez', function () {
    $seller = Seller::factory()->pending()->create();

    $seller->fill(['status' => 'approved', 'commission_rate' => 0]);

    expect($seller->status)->toBe(SellerStatus::Pending)
        ->and($seller->commission_rate)->toBeNull();
});

test('üye hesabını silince siparişi korunur', function () {
    $order = Order::factory()->create();

    $order->user->delete();

    expect($order->refresh()->user_id)->toBeNull();
});
