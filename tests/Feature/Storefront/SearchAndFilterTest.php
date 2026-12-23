<?php

use App\Livewire\Storefront\SearchPage;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Seller;
use Livewire\Livewire;

/**
 * @param  array<string, mixed>  $attributes
 * @param  array<int, array<string, mixed>>  $variants
 */
function searchProduct(string $name, array $attributes = [], array $variants = [[]]): Product
{
    $product = Product::factory()->create(['name' => $name, 'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(), ...$attributes]);

    foreach ($variants as $variant) {
        ProductVariant::factory()->for($product)->create($variant);
    }

    return $product;
}

/**
 * @param  array<string, string>  $query
 * @return array<int, string>
 */
function searchResults(array $query): array
{
    return Livewire::withQueryParams($query)->test(SearchPage::class)->instance()->products->pluck('name')->sort()->values()->all();
}

test('ürün adında ve markada arar', function () {
    searchProduct('Koşu Ayakkabısı', ['brand_id' => Brand::factory()->create(['name' => 'Karaçam', 'slug' => 'karacam'])]);
    searchProduct('Yürüyüş Ayakkabısı');
    searchProduct('Yoga Matı');

    expect(searchResults(['q' => 'ayakkabı']))->toBe(['Koşu Ayakkabısı', 'Yürüyüş Ayakkabısı'])
        ->and(searchResults(['q' => 'karaçam ayakkabı']))->toBe(['Koşu Ayakkabısı'])
        // Türkçe karakter kullanmadan yazan da bulur
        ->and(searchResults(['q' => 'kosu ayakkabisi']))->toBe(['Koşu Ayakkabısı'])
        ->and(searchResults(['q' => '%']))->toBe([])
        ->and(searchResults([]))->toHaveCount(3);
});

test('filtreler adresten okunur ve birlikte çalışır', function () {
    $brand = Brand::factory()->create(['slug' => 'defne']);
    $category = Category::factory()->create(['slug' => 'giyim']);
    $child = Category::factory()->create(['parent_id' => $category->id]);

    searchProduct('Uygun', ['brand_id' => $brand->id, 'category_id' => $child->id], [['color' => 'Mavi', 'size' => 'M', 'price' => 500, 'discount_price' => 150]]);
    searchProduct('Pahalı', ['brand_id' => $brand->id, 'category_id' => $child->id], [['color' => 'Mavi', 'size' => 'M', 'price' => 500]]);
    searchProduct('Başka marka', ['category_id' => $child->id], [['color' => 'Mavi', 'size' => 'M', 'price' => 150]]);

    $query = ['marka' => 'defne', 'kategori' => 'giyim', 'min' => '100', 'max' => '200', 'renk' => 'Mavi', 'beden' => 'M'];

    expect(searchResults($query))->toBe(['Uygun']);

    // Paylaşılan bağlantı aynı sonucu açar
    $this->get('/arama?'.http_build_query($query))->assertOk()->assertSee('Uygun')->assertDontSee('Pahalı');
});

test('renk ve beden aynı varyantta aranır', function () {
    searchProduct('Karışık', [], [['color' => 'Mavi', 'size' => 'S'], ['color' => 'Siyah', 'size' => 'L']]);

    expect(searchResults(['renk' => 'Mavi', 'beden' => 'S']))->toBe(['Karışık'])
        ->and(searchResults(['renk' => 'Mavi', 'beden' => 'L']))->toBe([]);
});

test('puan filtresi onaylı yorumların ortalamasını kullanır', function () {
    $good = searchProduct('İyi');
    $bad = searchProduct('Kötü');
    Review::factory()->approved()->for($good)->create(['rating' => 4]);
    Review::factory()->approved()->for($bad)->create(['rating' => 2]);
    Review::factory()->for($bad)->count(5)->create(['rating' => 5]);

    expect(searchResults(['puan' => '4']))->toBe(['İyi']);
});

test('geçersiz filtre değerleri sayfayı bozmaz', function (string $query) {
    searchProduct('Ürün');

    $this->get("/arama?{$query}")->assertOk();
})->with(['min=abc&max=-1&puan=99', 'marka=olmayan', 'sayfa=999', 'sirala=yanlis']);

test('öneriler yalnızca görünen ürün ve markaları döndürür', function () {
    $visible = searchProduct('Kamp Çadırı', ['brand_id' => Brand::factory()->create(['name' => 'Kampçı', 'slug' => 'kampci'])]);
    searchProduct('Kamp Sandalyesi', ['seller_id' => Seller::factory()->pending()]);

    $this->getJson('/arama/oneriler?q=kamp')
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.type', 'Marka')
        ->assertJsonPath('1.url', route('products.show', $visible));

    $this->getJson('/arama/oneriler?q=k')->assertExactJson([]);
});

test('mağaza sayfası yalnızca o satıcının ürünlerini gösterir', function () {
    $own = searchProduct('Benim Ürünüm');
    searchProduct('Başkasının Ürünü');

    $this->get(route('stores.show', $own->seller))->assertOk()->assertSee('Benim Ürünüm')->assertDontSee('Başkasının Ürünü');
    $this->get(route('stores.show', Seller::factory()->pending()->create()))->assertNotFound();
});
