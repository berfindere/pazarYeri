<?php

use App\Enums\ProductStatus;
use App\Livewire\Seller\ProductEditor;
use App\Livewire\Seller\Products;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function variantRow(array $overrides = []): array
{
    return ['id' => '', 'color' => 'Mavi', 'size' => 'M', 'price' => '199.90', 'discount_price' => '', 'stock' => '5', ...$overrides];
}

beforeEach(function () {
    Storage::fake('public');
    $this->seller = Seller::factory()->create();
    $this->actingAs($this->seller->user);
});

test('satıcı görselli ve varyantlı ürün ekler', function () {
    Livewire::test(ProductEditor::class)
        ->set('form.name', 'Keten Gömlek')
        ->set('form.category_id', (string) Category::factory()->create()->id)
        ->set('form.variants', [variantRow(), variantRow(['size' => 'L', 'discount_price' => '149.90'])])
        ->set('images', [UploadedFile::fake()->image('on.jpg', 600, 600), UploadedFile::fake()->image('arka.png', 600, 600)])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('seller.products'));

    $product = $this->seller->products()->sole();
    expect($product->slug)->toBe('keten-gomlek')
        ->and($product->variants)->toHaveCount(2)
        ->and($product->getMedia('images'))->toHaveCount(2);

    $this->get('/urun/keten-gomlek')->assertOk();
});

test('ürün formu hatalı girişleri reddeder', function () {
    Livewire::test(ProductEditor::class)
        ->set('form.variants', [variantRow(['discount_price' => '500', 'stock' => '-1']), variantRow(['color' => 'mavi'])])
        ->set('images', [UploadedFile::fake()->create('belge.pdf', 10, 'application/pdf')])
        ->assertHasErrors('images.0')
        ->set('images', [])
        ->call('save')
        ->assertHasErrors(['form.name', 'form.category_id', 'form.variants', 'form.variants.0.discount_price', 'form.variants.0.stock'])
        ->assertSee('İndirimli fiyat normal fiyattan düşük olmalıdır.');
});

test('virgüllü fiyat ve sıfırla başlayan stok kabul edilir', function () {
    Livewire::test(ProductEditor::class)
        ->set('form.name', 'Kupa')
        ->set('form.category_id', (string) Category::factory()->create()->id)
        ->set('form.variants', [variantRow(['price' => '249,90', 'stock' => '07'])])
        ->call('save')
        ->assertHasNoErrors();

    expect($this->seller->products()->sole()->variants->sole())->price->toBe('249.90')->stock->toBe(7);
});

test('düzenlemede varyantlar güncellenir, eklenir ve silinir', function () {
    $product = Product::factory()->for($this->seller)->create();
    [$kept, $removed] = ProductVariant::factory()->count(2)->sequence(['color' => 'Siyah'], ['color' => 'Beyaz'])->for($product)->create();
    $orderItem = OrderItem::factory()->create(['variant_id' => $removed->id, 'product_name' => 'Eski ürün']);

    Livewire::test(ProductEditor::class, ['product' => $product])
        ->set('form.name', 'Yeni Ad')
        ->set('form.variants', [variantRow(['id' => (string) $kept->id, 'price' => '250']), variantRow(['color' => 'Gri'])])
        ->call('save')
        ->assertHasNoErrors();

    expect($product->refresh()->name)->toBe('Yeni Ad')
        ->and($product->variants()->count())->toBe(2)
        ->and($kept->refresh()->price)->toBe('250.00')
        ->and($removed->fresh())->toBeNull()
        ->and($orderItem->refresh()->product_name)->toBe('Eski ürün');
});

test('satıcı başkasının ürününü düzenleyemez', function () {
    $other = Product::factory()->has(ProductVariant::factory(), 'variants')->create();

    $this->get("/satici/urunler/{$other->id}/duzenle")->assertForbidden();

    Livewire::test(ProductEditor::class, ['product' => $other])->assertForbidden();
    Livewire::test(Products::class)->call('delete', $other->id)->assertForbidden();
    Livewire::test(Products::class)->call('toggleStatus', $other->id)->assertForbidden();
    Livewire::test(Products::class)->call('updateStock', $other->variants->sole()->id, '1')->assertForbidden();
    Livewire::test(Products::class)->assertDontSee($other->name);
});

test('başka ürünün varyantı forma eklenemez', function () {
    $product = Product::factory()->for($this->seller)->create();
    $foreign = ProductVariant::factory()->create(['price' => 100]);

    Livewire::test(ProductEditor::class, ['product' => $product])
        ->set('form.variants', [variantRow(['id' => (string) $foreign->id, 'price' => '1'])])
        ->call('save')
        ->assertHasErrors('form.variants.0.id');

    expect($foreign->refresh()->price)->toBe('100.00');
});

test('satıcı stok günceller, ürünü pasif yapar ve siler', function () {
    $product = Product::factory()->for($this->seller)->has(ProductVariant::factory(), 'variants')->create();
    $variant = $product->variants->sole();

    $page = Livewire::test(Products::class);

    $page->call('updateStock', $variant->id, '42');
    expect($variant->refresh()->stock)->toBe(42);

    $page->call('updateStock', $variant->id, '-5');
    expect($variant->refresh()->stock)->toBe(42);

    $page->call('toggleStatus', $product->id);
    expect($product->refresh()->status)->toBe(ProductStatus::Passive);
    $this->get(route('products.show', $product))->assertNotFound();

    $page->call('delete', $product->id);
    $this->assertSoftDeleted($product);
});
