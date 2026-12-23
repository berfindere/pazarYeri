<?php

use App\Livewire\Storefront\CartPage;
use App\Livewire\Storefront\ProductPage;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

test('misafir ürün ekler ve sepetinde görür', function () {
    $variant = ProductVariant::factory()->create(['price' => 400, 'stock' => 5]);

    Livewire::test(ProductPage::class, ['product' => $variant->product])
        ->call('addToCart')
        ->assertDispatched('cart-updated', count: 1);

    $this->get('/sepet')->assertOk()->assertSee($variant->product->name)->assertSee('400,00 TL');
});

test('aynı ürün tekrar eklenince adedi artar', function () {
    $variant = ProductVariant::factory()->create(['stock' => 5]);

    app(CartService::class)->add($variant, 2);
    app(CartService::class)->add($variant);

    expect(CartItem::sole()->quantity)->toBe(3);
});

test('stoktan fazla ürün eklenemez', function () {
    $variant = ProductVariant::factory()->create(['stock' => 2]);
    app(CartService::class)->add($variant, 2);

    expect(fn () => app(CartService::class)->add($variant))->toThrow(ValidationException::class, 'Stokta yalnızca 2 adet var.');

    Livewire::test(CartPage::class)
        ->call('setQuantity', CartItem::sole()->id, 3)
        ->assertSee('Stokta yalnızca 2 adet var.');

    expect(CartItem::sole()->quantity)->toBe(2);
});

test('satışta olmayan ürün sepete eklenemez', function () {
    $variant = ProductVariant::factory()->for(Product::factory()->passive())->create();

    app(CartService::class)->add($variant);
})->throws(ValidationException::class, 'satışta değil');

test('sepette adet değişir ve ürün silinir', function () {
    app(CartService::class)->add(ProductVariant::factory()->create(['price' => 100, 'stock' => 9]));
    $id = CartItem::sole()->id;

    Livewire::test(CartPage::class)
        ->call('setQuantity', $id, 4)->assertSee('400,00 TL')
        ->call('setQuantity', $id, 0)->assertSee('Sepetiniz boş');

    expect(CartItem::count())->toBe(0);
});

test('başkasının sepet satırı değiştirilemez', function () {
    $other = CartItem::factory()->create(['quantity' => 1]);
    $this->actingAs(User::factory()->create());

    Livewire::test(CartPage::class)->call('remove', $other->id)->assertNotFound();

    expect($other->fresh())->not->toBeNull();
});

test('giriş yapınca misafir sepeti kullanıcı sepetine birleşir', function () {
    $shared = ProductVariant::factory()->create(['stock' => 5]);
    $guestOnly = ProductVariant::factory()->create(['stock' => 5]);
    $user = User::factory()->create();
    CartItem::factory()->for(Cart::factory()->for($user))->create(['variant_id' => $shared->id, 'quantity' => 4]);

    app(CartService::class)->add($shared, 3);
    app(CartService::class)->add($guestOnly);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasNoErrors();

    $cart = Cart::sole();
    expect($cart->user_id)->toBe($user->id)
        ->and($cart->items()->pluck('quantity', 'variant_id')->all())
        // 4 + 3, stoktaki 5 adetle sınırlanır
        ->toEqual([$shared->id => 5, $guestOnly->id => 1]);
});

test('ürünler satıcıya göre gruplanır ve kargo satıcı başına görünür', function () {
    foreach (['Birinci Mağaza' => 500, 'İkinci Mağaza' => 100] as $store => $price) {
        $product = Product::factory()->for(Seller::factory()->create(['store_name' => $store]));
        app(CartService::class)->add(ProductVariant::factory()->for($product)->create(['price' => $price]));
    }

    Livewire::test(CartPage::class)
        ->assertSeeInOrder(['Birinci Mağaza', 'Kargo ücretsiz', 'İkinci Mağaza', '49,90 TL'])
        ->assertSee('649,90 TL');
});

test('satıştan kalkan ürün toplama girmez, stoğu azalanın adedi düşer', function () {
    $removed = ProductVariant::factory()->create(['price' => 1000, 'stock' => 5]);
    $reduced = ProductVariant::factory()->create(['price' => 400, 'stock' => 5]);
    app(CartService::class)->add($removed);
    app(CartService::class)->add($reduced, 5);

    $removed->product->delete();
    $reduced->update(['stock' => 2]);

    Livewire::test(CartPage::class)
        ->assertSee('Artık satın alınamıyor')
        ->assertSee('adedi düşürüldü')
        ->assertSee('800,00 TL')
        ->assertDontSee('1.800,00 TL');
});
