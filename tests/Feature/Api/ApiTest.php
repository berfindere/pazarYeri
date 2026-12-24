<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SubOrder;
use App\Models\User;

function apiToken(User $user): string
{
    return test()->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 'Test'])
        ->assertOk()->json('data.token');
}

test('giriş yapıp sepete ürün eklenir ve siparişler listelenir', function () {
    $user = User::factory()->customer()->create();
    $variant = ProductVariant::factory()->create(['price' => 100, 'discount_price' => 80, 'stock' => 3]);
    $order = Order::factory()->paid()->for($user)->create();
    SubOrder::factory()->for($order)->has(OrderItem::factory(), 'items')->create();
    Order::factory()->create();

    $this->withToken(apiToken($user));

    $item = $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'quantity' => 2])
        ->assertCreated()
        ->assertJsonPath('data.subtotal', '160.00')
        ->assertJsonPath('data.shipping', '49.90')
        ->assertJsonPath('data.total', '209.90')
        ->json('data.items.0.id');

    $this->patchJson("/api/v1/cart/items/{$item}", ['quantity' => 3])->assertOk()->assertJsonPath('data.items.0.quantity', 3);
    $this->patchJson("/api/v1/cart/items/{$item}", ['quantity' => 4])->assertUnprocessable()->assertJsonPath('errors.cart.0', 'Stokta yalnızca 3 adet var.');
    $this->deleteJson("/api/v1/cart/items/{$item}")->assertOk()->assertJsonCount(0, 'data.items');

    $this->getJson('/api/v1/orders')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.order_number', $order->order_number);
    $this->getJson("/api/v1/orders/{$order->order_number}")->assertOk()->assertJsonCount(1, 'data.sellers.0.items');
});

test('ürünler sayfalanır, filtrelenir ve aranır', function () {
    $category = Category::factory()->create(['slug' => 'ayakkabi']);
    Product::factory()->count(3)->for($category)->has(ProductVariant::factory()->state(['price' => 100]), 'variants')->create();
    $boot = Product::factory()->for($category)->has(ProductVariant::factory()->state(['price' => 900]), 'variants')->create(['name' => 'Trekking Botu', 'slug' => 'trekking-botu']);
    Product::factory()->passive()->for($category)->create();

    $this->getJson('/api/v1/products?category=ayakkabi&per_page=2')->assertOk()
        ->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 4)->assertJsonStructure(['links' => ['next'], 'data' => [['id', 'name', 'price', 'image', 'in_stock']]]);
    $this->getJson('/api/v1/products?min_price=500')->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'trekking-botu');
    $this->getJson('/api/v1/products?q=trekking')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/products/trekking-botu')->assertOk()->assertJsonPath('data.variants.0.id', $boot->variants->sole()->id)->assertJsonPath('data.seller.slug', $boot->seller->slug);
    $this->getJson('/api/v1/categories')->assertOk()->assertJsonFragment(['slug' => 'ayakkabi']);
});

test('hatalar ortak biçimdedir', function () {
    $this->getJson('/api/v1/cart')->assertUnauthorized()->assertExactJson(['message' => 'Bu işlem için giriş yapmalısınız.', 'code' => 'unauthenticated']);
    $this->getJson('/api/v1/products/yok')->assertNotFound()->assertExactJson(['message' => 'Kayıt bulunamadı.', 'code' => 'not_found']);
    $this->getJson('/api/v1/olmayan')->assertNotFound()->assertJsonPath('code', 'not_found');
    $this->deleteJson('/api/v1/products')->assertStatus(405)->assertJsonPath('code', 'method_not_allowed');
    $this->getJson('/api/v1/products?per_page=500&sort=yanlis')->assertUnprocessable()->assertJsonPath('code', 'validation_failed')->assertJsonStructure(['errors' => ['per_page', 'sort']]);
    // Accept başlığı gönderilmese de yanıt JSON'dur
    $this->get('/api/v1/cart')->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
});

test('hatalı şifre reddedilir ve denemeler sınırlanır', function () {
    $user = User::factory()->create();
    $attempt = fn () => $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'yanlis', 'device_name' => 'Test']);

    foreach (range(1, 5) as $_) {
        $attempt()->assertUnprocessable()->assertJsonPath('errors.email.0', 'E-posta veya şifre hatalı.');
    }

    $attempt()->assertTooManyRequests()->assertJsonPath('code', 'too_many_requests')->assertHeader('Retry-After');
});

test('genel istek sınırı uygulanır', function () {
    $this->getJson('/api/v1/categories')->assertHeader('X-RateLimit-Limit', 60);
});

test('e-postası doğrulanmamış üye sepeti kullanamaz', function () {
    $this->withToken(apiToken(User::factory()->unverified()->create()))
        ->getJson('/api/v1/cart')->assertForbidden()->assertJsonPath('code', 'email_not_verified');
});

test('başkasının siparişi görülemez', function () {
    $this->withToken(apiToken(User::factory()->create()))
        ->getJson('/api/v1/orders/'.Order::factory()->create()->order_number)
        ->assertForbidden()->assertJsonPath('code', 'forbidden');
});

test('çıkış yalnızca o cihazın jetonunu siler', function () {
    $user = User::factory()->create();
    $token = apiToken($user);
    apiToken($user);

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

    expect($user->tokens()->count())->toBe(1);
});

test('beklenmeyen hatanın ayrıntısı canlıda gizlenir', function () {
    config(['app.debug' => false]);
    Route::middleware('api')->get('/api/v1/patla', fn () => throw new RuntimeException('gizli bilgi'));

    $this->getJson('/api/v1/patla')->assertServerError()->assertExactJson(['message' => 'Beklenmeyen bir hata oluştu.', 'code' => 'server_error']);
});
