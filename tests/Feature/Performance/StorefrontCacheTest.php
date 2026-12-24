<?php

use App\Enums\ProductStatus;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use Illuminate\Support\Facades\DB;

function homeQueryCount(): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    test()->get('/')->assertOk();
    DB::disableQueryLog();

    return count(DB::getQueryLog());
}

test('ana sayfa blokları ikinci açılışta önbellekten gelir', function () {
    Product::factory()->count(5)->has(ProductVariant::factory(), 'variants')->create();
    Banner::factory()->create();

    $first = homeQueryCount();

    expect(homeQueryCount())->toBeLessThan($first)->and($first)->toBeLessThan(15);
});

test('ürün, kategori, banner ve satıcı değişince önbellek temizlenir', function () {
    $product = Product::factory()->has(ProductVariant::factory(), 'variants')->create(['name' => 'Eski Kupa']);
    $category = Category::factory()->create(['name' => 'Eski Kategori']);
    $banner = Banner::factory()->create(['title' => 'Eski Kampanya']);
    $this->get('/')->assertSee('Eski Kupa')->assertSee('Eski Kategori')->assertSee('Eski Kampanya');

    $product->update(['name' => 'Yeni Kupa']);
    $category->update(['name' => 'Yeni Kategori']);
    $banner->update(['title' => 'Yeni Kampanya']);
    $this->get('/')->assertSee('Yeni Kupa')->assertSee('Yeni Kategori')->assertSee('Yeni Kampanya')->assertDontSee('Eski');

    $added = Product::factory()->has(ProductVariant::factory(), 'variants')->create(['name' => 'Taze Ürün']);
    $this->get('/')->assertSee('Taze Ürün');

    $added->update(['status' => ProductStatus::Passive]);
    $this->get('/')->assertDontSee('Taze Ürün');

    Seller::query()->findOrFail($product->seller_id)->forceFill(['status' => 'rejected'])->save();
    $this->get('/')->assertDontSee('Yeni Kupa');
});

test('fiyat ve stok önbelleğe alınmaz', function () {
    $variant = ProductVariant::factory()->create(['price' => 100]);
    $this->get('/')->assertSee('100,00 TL');

    $variant->update(['price' => 175]);

    $this->get('/')->assertSee('175,00 TL');
});
