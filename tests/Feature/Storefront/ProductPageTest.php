<?php

use App\Livewire\Storefront\ProductPage;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;

test('ürün sayfası slug ile açılır ve satıcıyı gösterir', function () {
    $product = Product::factory()->has(ProductVariant::factory(), 'variants')->create();

    $this->get("/urun/{$product->slug}")
        ->assertOk()
        ->assertSee($product->name)
        ->assertSee($product->seller->store_name)
        ->assertSee('Sepete ekle');
});

test('varyant değişince fiyat ve stok güncellenir', function () {
    $product = Product::factory()->create();
    ProductVariant::factory()->for($product)->create(['color' => 'Siyah', 'size' => 'M', 'price' => 100, 'stock' => 20]);
    ProductVariant::factory()->for($product)->create(['color' => 'Siyah', 'size' => 'L', 'price' => 1250.5, 'discount_price' => 999.9, 'stock' => 3]);
    ProductVariant::factory()->for($product)->create(['color' => 'Mavi', 'size' => 'L', 'price' => 175, 'stock' => 0]);

    Livewire::test(ProductPage::class, ['product' => $product])
        ->assertSee('100,00 TL')->assertSee('Stokta var')
        ->call('selectSize', 'L')
        ->assertSee('999,90 TL')->assertSee('1.250,50 TL')->assertSee('Son 3 ürün')
        ->call('selectColor', 'Mavi')
        ->assertSee('175,00 TL')->assertSee('Stokta yok')
        ->call('selectSize', 'olmayan')
        ->assertSee('175,00 TL');
});

test('sayfa açılınca stoktaki ilk varyant seçilir', function () {
    $product = Product::factory()->create();
    ProductVariant::factory()->outOfStock()->for($product)->create();
    $inStock = ProductVariant::factory()->for($product)->create();

    Livewire::test(ProductPage::class, ['product' => $product])->assertSet('variantId', $inStock->id);
});

test('varyantı olmayan ürünün sayfası da açılır', function () {
    $this->get(route('products.show', Product::factory()->create()))->assertOk()->assertSee('şu anda satışta değil');
});

test('ürüne birden çok görsel eklenir ve küçük resimleri oluşur', function () {
    Storage::fake('public');
    $product = Product::factory()->create();

    foreach (['a.jpg', 'b.png'] as $name) {
        $product->addMedia(UploadedFile::fake()->image($name, 1200, 900))->toMediaCollection('images');
    }

    expect($product->getMedia('images'))->toHaveCount(2);

    $thumb = $product->getFirstMedia('images')->getPath('thumb');
    expect(getimagesize($thumb))->toMatchArray([400, 400, IMAGETYPE_WEBP]);
});

test('görsel olmayan dosya ürüne eklenemez', function () {
    Storage::fake('public');

    Product::factory()->create()
        ->addMedia(UploadedFile::fake()->createWithContent('belge.txt', 'metin'))
        ->toMediaCollection('images');
})->throws(FileUnacceptableForCollection::class);
