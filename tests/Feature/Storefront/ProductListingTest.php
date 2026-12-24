<?php

use App\Livewire\Storefront\CategoryPage;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Seller;
use App\Models\SubOrder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function productWithPrice(Category $category, float $price, ?float $discount = null): Product
{
    return Product::factory()
        ->for($category)
        ->has(ProductVariant::factory()->state(['price' => $price, 'discount_price' => $discount]), 'variants')
        ->create();
}

test('ana kategori alt kategorilerin ürünlerini de listeler', function () {
    $root = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $root->id]);
    $inChild = productWithPrice($child, 100);
    $other = productWithPrice(Category::factory()->create(), 100);

    Livewire::test(CategoryPage::class, ['category' => $root])
        ->assertSee($inChild->name)
        ->assertDontSee($other->name);
});

test('pasif ürün ve onaysız satıcının ürünü vitrinde görünmez', function () {
    $category = Category::factory()->create();
    $passive = Product::factory()->passive()->for($category)->create();
    $unapproved = Product::factory()->for($category)->for(Seller::factory()->pending())->create();

    Livewire::test(CategoryPage::class, ['category' => $category])->assertSee('0 ürün');

    $this->get(route('products.show', $passive))->assertNotFound();
    $this->get(route('products.show', $unapproved))->assertNotFound();
});

test('kategori sayfasında 24 ürün gösterilir', function () {
    $category = Category::factory()->create();
    Product::factory()->count(25)->for($category)->has(ProductVariant::factory(), 'variants')->create();

    $page = Livewire::test(CategoryPage::class, ['category' => $category]);

    expect($page->instance()->products->count())->toBe(24)
        ->and($page->instance()->products->total())->toBe(25);
});

test('fiyat sıralaması indirimli fiyatı kullanır', function () {
    $category = Category::factory()->create();
    $middle = productWithPrice($category, 200);
    $cheapest = productWithPrice($category, 500, 100);
    $expensive = productWithPrice($category, 300);

    $page = Livewire::test(CategoryPage::class, ['category' => $category])->set('sort', 'fiyat-artan');
    expect($page->instance()->products->pluck('id')->all())->toBe([$cheapest->id, $middle->id, $expensive->id]);

    $page->set('sort', 'fiyat-azalan');
    expect($page->instance()->products->pluck('id')->all())->toBe([$expensive->id, $middle->id, $cheapest->id]);
});

test('en çok değerlendirilen sıralaması yalnızca onaylı yorumları sayar', function () {
    $category = Category::factory()->create();
    $approved = productWithPrice($category, 100);
    $unapproved = productWithPrice($category, 100);
    Review::factory()->approved()->for($approved)->create();
    Review::factory()->count(3)->for($unapproved)->create();

    $page = Livewire::test(CategoryPage::class, ['category' => $category])->set('sort', 'cok-degerlendirilen');

    expect($page->instance()->products->pluck('id')->all())->toBe([$approved->id, $unapproved->id]);
});

test('adres çubuğundaki geçersiz sıralama sayfayı bozmaz', function () {
    $this->get(route('categories.show', Category::factory()->create()).'?sirala=yanlis')->assertOk();
});

test('çok satanlar yalnızca ödenmiş siparişlerden oluşur', function () {
    $sold = productWithPrice(Category::factory()->create(), 100);
    $unpaid = productWithPrice(Category::factory()->create(), 100);

    foreach ([[$sold, Order::factory()->paid()], [$unpaid, Order::factory()]] as [$product, $order]) {
        OrderItem::factory()->for(SubOrder::factory()->for($order))->create(['variant_id' => $product->variants->sole()->id]);
    }

    expect(Product::query()->bestSelling()->pluck('id')->all())->toBe([$sold->id]);
});

test('ürün sayısı artınca sorgu sayısı artmaz', function (string $url) {
    $category = Category::factory()->create(['slug' => 'deneme']);

    $countQueries = function () use ($url): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($url)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $products = fn (int $count) => Product::factory()->count($count)->for($category)->has(ProductVariant::factory()->count(2), 'variants')->create();

    $products(2);
    $withTwo = $countQueries();
    $products(8);

    expect($countQueries())->toBeLessThanOrEqual($withTwo)->and($withTwo)->toBeLessThan(15);
})->with(['/', '/kategori/deneme']);
