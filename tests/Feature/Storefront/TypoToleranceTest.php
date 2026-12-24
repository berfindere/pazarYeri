<?php

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ProductSearch;

beforeEach(function () {
    foreach (['Koşu Ayakkabısı', 'Kablosuz Mouse', 'Granit Tencere Seti', 'Yoga Matı'] as $name) {
        Product::factory()->has(ProductVariant::factory(), 'variants')->create(['name' => $name, 'slug' => Str::slug($name)]);
    }
    Brand::factory()->create(['name' => 'Karaçam']);
});

test('yazım hatalı arama doğru ürünü bulur', function (string $typed, string $expected) {
    $this->get('/arama?q='.urlencode($typed))->assertOk()->assertSee($expected)->assertSee('için sonuçlar gösteriliyor');
})->with([
    'eksik harf' => ['ayakabı', 'Koşu Ayakkabısı'],
    'Türkçe karaktersiz ve hatalı' => ['kosu ayakabi', 'Koşu Ayakkabısı'],
    'yanlış harf' => ['kablosuz mause', 'Kablosuz Mouse'],
    'fazla harf' => ['tenccere', 'Granit Tencere Seti'],
]);

test('doğru yazılan veya çok farklı kelime düzeltilmez', function (string $term) {
    expect(app(ProductSearch::class)->correct($term))->toBe($term);
})->with(['ayakkabı', 'ayak', 'mouse', 'karaçam', 'buzdolabı', '128', 'xy']);

test('alakasız aramada sonuç çıkmaz', function () {
    $this->get('/arama?q=helikopter')->assertOk()->assertSee('Ürün bulunamadı');
});

test('öneriler de yazım hatasını düzeltir', function () {
    $this->getJson('/arama/oneriler?q=ayakabi')->assertJsonPath('0.label', 'Koşu Ayakkabısı');
});

test('Scout sürücüsü seçilince arama ona sorulur', function () {
    config(['scout.driver' => 'collection']);

    $results = Product::query()->tap(fn ($query) => app(ProductSearch::class)->apply($query, 'Mouse'))->pluck('name')->all();

    expect($results)->toBe(['Kablosuz Mouse']);
});
