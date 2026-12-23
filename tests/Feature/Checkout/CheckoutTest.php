<?php

use App\Enums\CheckoutStatus;
use App\Enums\PaymentStatus;
use App\Livewire\Storefront\Checkout;
use App\Models\Address;
use App\Models\Category;
use App\Models\CheckoutAttempt;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\User;
use App\Notifications\OrderPlaced;
use App\Payments\PaymentGateway;
use App\Payments\PaymentResult;
use App\Payments\SimulatorGateway;
use App\Services\CartService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

function customerWithAddress(): User
{
    return User::factory()->customer()->has(Address::factory()->default())->create();
}

/**
 * Müşterinin sepetine ürünleri ekler ve ödeme sayfasını açar.
 *
 * @param  array<int, array{ProductVariant, int}>  $items
 */
function startCheckout(User $user, array $items): CheckoutAttempt
{
    test()->actingAs($user);

    foreach ($items as [$variant, $quantity]) {
        app(CartService::class)->add($variant, $quantity);
    }

    Livewire::test(Checkout::class)->set('acceptsContract', true)->call('pay')->assertHasNoErrors()->assertRedirect();

    return CheckoutAttempt::query()->whereBelongsTo($user)->latest('id')->firstOrFail();
}

/**
 * Ödeme kuruluşunun dönüş isteğini taklit eder.
 */
function returnFromPayment(CheckoutAttempt $attempt, bool $approved = true): CheckoutAttempt
{
    SimulatorGateway::decide((string) $attempt->provider_token, $approved);

    test()->post('/odeme/donus', ['token' => $attempt->provider_token])->assertRedirect(route('checkout.result', $attempt));

    return $attempt->refresh();
}

function variantOf(Seller $seller, array $attributes = [], float $commission = 10): ProductVariant
{
    return ProductVariant::factory()
        ->for(Product::factory()->for($seller)->for(Category::factory()->state(['commission_rate' => $commission])))
        ->create($attributes);
}

test('iki satıcılı sepet ödenince 1 sipariş ve 2 alt sipariş oluşur', function () {
    Notification::fake();
    $user = customerWithAddress();
    $first = variantOf(Seller::factory()->create(), ['price' => 500, 'discount_price' => 400, 'stock' => 10, 'color' => 'Mavi'], 8);
    $second = variantOf(Seller::factory()->create(['commission_rate' => 20]), ['price' => 100, 'stock' => 3]);

    $attempt = startCheckout($user, [[$first, 2], [$second, 1]]);

    // Ödeme onaylanmadan hiçbir şey değişmez
    expect(Order::count())->toBe(0)->and($first->refresh()->stock)->toBe(10);

    expect(returnFromPayment($attempt)->status)->toBe(CheckoutStatus::Completed);

    $order = Order::sole();
    expect($order->subOrders)->toHaveCount(2)
        ->and($order->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->subtotal)->toBe('900.00')
        ->and($order->shipping)->toBe('49.90')
        ->and($order->total)->toBe('949.90')
        ->and($order->address['city'])->toBe('İstanbul')
        ->and($order->payments->sole()->amount)->toBe('949.90')
        // 800 TL'nin %8'i ve satıcıya özel %20
        ->and($order->subOrders->pluck('commission_amount')->all())->toBe(['64.00', '20.00'])
        ->and($order->items->pluck('product_name')->first())->toBe("{$first->product->name} (Mavi)")
        ->and($first->refresh()->stock)->toBe(8)
        ->and($second->refresh()->stock)->toBe(2)
        ->and(app(CartService::class)->count())->toBe(0);

    Notification::assertSentTo($user, OrderPlaced::class);
    expect(new OrderPlaced($order))->toBeInstanceOf(ShouldQueue::class);
});

test('son 1 stoklu ürünü iki kullanıcı aynı anda alamaz', function () {
    $variant = variantOf(Seller::factory()->create(), ['price' => 400, 'stock' => 1]);

    // İkisi de stok varken ödeme sayfasına geçer ve öder
    $first = startCheckout(customerWithAddress(), [[$variant, 1]]);
    $second = startCheckout(customerWithAddress(), [[$variant, 1]]);

    $gateway = Mockery::mock(SimulatorGateway::class)->makePartial();
    $gateway->shouldReceive('refund')->once()->andReturnTrue();
    app()->instance(PaymentGateway::class, $gateway);

    expect(returnFromPayment($first)->status)->toBe(CheckoutStatus::Completed)
        ->and(returnFromPayment($second)->status)->toBe(CheckoutStatus::Refunded)
        ->and(Order::count())->toBe(1)
        ->and($variant->refresh()->stock)->toBe(0);

    $this->get(route('checkout.result', $second))->assertOk()->assertSee('ödemeniz iade edildi');
});

test('ödeme başarısızsa hiçbir kayıt değişmez', function () {
    $user = customerWithAddress();
    $variant = variantOf(Seller::factory()->create(), ['stock' => 5]);
    $attempt = returnFromPayment(startCheckout($user, [[$variant, 2]]), approved: false);

    expect($attempt->status)->toBe(CheckoutStatus::Failed)
        ->and(Order::count())->toBe(0)
        ->and(Payment::count())->toBe(0)
        ->and($variant->refresh()->stock)->toBe(5)
        ->and(app(CartService::class)->count())->toBe(2);

    $this->get(route('checkout.result', $attempt))->assertSee('Ödeme alınamadı')->assertSee('Tekrar dene');
});

test('aynı form iki kez gönderilirse tek ödeme başlar', function () {
    $this->actingAs(customerWithAddress());
    app(CartService::class)->add(variantOf(Seller::factory()->create()));

    $page = Livewire::test(Checkout::class)->set('acceptsContract', true);
    $page->call('pay');
    $page->call('pay');

    expect(CheckoutAttempt::count())->toBe(1);
});

test('ödeme dönüşü iki kez gelirse tek sipariş oluşur', function () {
    $variant = variantOf(Seller::factory()->create(), ['stock' => 5]);
    $attempt = startCheckout(customerWithAddress(), [[$variant, 1]]);

    returnFromPayment($attempt);
    returnFromPayment($attempt);

    expect(Order::count())->toBe(1)->and($variant->refresh()->stock)->toBe(4);
});

test('sipariş, ödeme başladıktan sonra değişen fiyattan etkilenmez', function () {
    $variant = variantOf(Seller::factory()->create(), ['price' => 400]);
    $attempt = startCheckout(customerWithAddress(), [[$variant, 1]]);

    $variant->update(['price' => 9999]);
    returnFromPayment($attempt);

    expect(Order::sole()->total)->toBe('400.00');
});

test('eksik tutar tahsil edilirse sipariş oluşmaz ve ödeme iade edilir', function () {
    $attempt = startCheckout(customerWithAddress(), [[variantOf(Seller::factory()->create(), ['price' => 400]), 1]]);

    $gateway = Mockery::mock(SimulatorGateway::class)->makePartial();
    $gateway->shouldReceive('result')->andReturn(new PaymentResult(true, 'X', 100));
    $gateway->shouldReceive('refund')->once()->andReturnFalse();
    app()->instance(PaymentGateway::class, $gateway);

    expect(returnFromPayment($attempt)->status)->toBe(CheckoutStatus::RefundFailed)->and(Order::count())->toBe(0);
});

test('kupon siparişe işlenir ve kullanım hakkı düşer', function () {
    $user = customerWithAddress();
    $coupon = Coupon::factory()->create(['code' => 'KOD', 'value' => 10, 'usage_limit' => 1]);
    $variant = variantOf(Seller::factory()->create(), ['price' => 400, 'stock' => 5]);

    $this->actingAs($user);
    app(CartService::class)->add($variant);
    app(CartService::class)->applyCoupon('KOD');
    returnFromPayment(startCheckout($user, []));

    expect(Order::sole())->discount->toBe('40.00')->total->toBe('360.00')->coupon_id->toBe($coupon->id);

    app(CartService::class)->add($variant);
    expect(fn () => app(CartService::class)->applyCoupon('KOD'))->toThrow('kullanım sınırı');
});

test('tutarın tamamını karşılayan kuponla ödeme sayfası açılmadan sipariş oluşur', function () {
    $user = customerWithAddress();
    Coupon::factory()->create(['code' => 'BEDAVA', 'value' => 100]);
    $this->actingAs($user);
    app(CartService::class)->add(variantOf(Seller::factory()->create(), ['price' => 400]));
    app(CartService::class)->applyCoupon('BEDAVA');

    expect(startCheckout($user, [])->status)->toBe(CheckoutStatus::Completed)->and(Order::sole()->total)->toBe('0.00');
});

test('sözleşme onayı ve kendi adresi zorunludur', function () {
    $this->actingAs(customerWithAddress());
    app(CartService::class)->add(variantOf(Seller::factory()->create()));

    Livewire::test(Checkout::class)
        ->set('addressId', (string) Address::factory()->create()->id)
        ->call('pay')
        ->assertHasErrors(['addressId', 'acceptsContract']);

    expect(CheckoutAttempt::count())->toBe(0);
});

test('boş sepetle ödeme sayfası sepete döner, misafir girişe yönlenir', function () {
    $this->get('/odeme')->assertRedirect(route('login'));
    $this->actingAs(customerWithAddress())->get('/odeme')->assertRedirect(route('cart'));
});

test('dönüş isteği CSRF jetonu istemez, oturum çerezi yazmaz, geçersiz jeton 404 verir', function () {
    $attempt = startCheckout(customerWithAddress(), [[variantOf(Seller::factory()->create()), 1]]);

    expect($this->post('/odeme/donus', ['token' => $attempt->provider_token])->headers->getCookies())->toBe([]);
    $this->post('/odeme/donus', ['token' => 'yok'])->assertNotFound();
});

test('tarayıcı kapansa da ödenen sepet siparişe dönüşür', function () {
    $paid = startCheckout(customerWithAddress(), [[variantOf(Seller::factory()->create()), 1]]);
    $waiting = startCheckout(customerWithAddress(), [[variantOf(Seller::factory()->create()), 1]]);
    SimulatorGateway::decide((string) $paid->provider_token, true);

    $this->travel(10)->minutes();
    $this->artisan('checkout:reconcile')->assertSuccessful();
    expect($paid->refresh()->status)->toBe(CheckoutStatus::Completed)
        ->and($waiting->refresh()->status)->toBe(CheckoutStatus::Pending);

    $this->travel(1)->hours();
    $this->artisan('checkout:reconcile')->assertSuccessful();
    expect($waiting->refresh()->status)->toBe(CheckoutStatus::Failed);
});
