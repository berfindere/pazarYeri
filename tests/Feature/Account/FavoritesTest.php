<?php

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

test('favori eklenir, listelenir ve çıkarılır', function () {
    $product = Product::factory()->has(ProductVariant::factory(), 'variants')->create();
    $this->actingAs(User::factory()->customer()->create());

    $this->postJson(route('favorites.toggle', $product))->assertExactJson(['favorite' => true]);
    $this->get('/hesabim/favoriler')->assertOk()->assertSee($product->name);

    $this->postJson(route('favorites.toggle', $product))->assertExactJson(['favorite' => false]);
    $this->get('/hesabim/favoriler')->assertDontSee($product->name);
});

test('misafir favori ekleyemez', function () {
    $this->postJson(route('favorites.toggle', Product::factory()->create()))->assertUnauthorized();
});

test('kalp simgeleri ürün başına sorgu eklemez', function () {
    $this->actingAs($user = User::factory()->customer()->create());
    $products = Product::factory()->count(6)->has(ProductVariant::factory(), 'variants')->create();
    $user->favorites()->attach($products->first());

    DB::enableQueryLog();
    $this->get('/arama')->assertOk();

    expect(collect(DB::getQueryLog())->filter(fn (array $query) => str_contains($query['query'], 'favorites')))->toHaveCount(1);
});
