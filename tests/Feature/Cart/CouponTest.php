<?php

use App\Enums\CouponType;
use App\Livewire\Storefront\CartPage;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\CartService;
use Livewire\Livewire;

beforeEach(function () {
    app(CartService::class)->add(ProductVariant::factory()->create(['price' => 400, 'stock' => 5]));
});

test('geçerli kupon indirimi toplamdan düşer', function () {
    Coupon::factory()->create(['code' => 'YUZDE10', 'value' => 10]);

    Livewire::test(CartPage::class)
        ->set('couponCode', ' yuzde10 ')
        ->call('applyCoupon')
        ->assertHasNoErrors()
        ->assertSee('40,00 TL')
        ->assertSee('360,00 TL')
        ->call('removeCoupon')
        ->assertDontSee('360,00 TL');
});

test('kullanılamayan kupon nedenini söyler', function (Closure $coupon, string $message) {
    $coupon();

    Livewire::test(CartPage::class)->set('couponCode', 'KOD')->call('applyCoupon')->assertHasErrors('couponCode')->assertSee($message);
})->with([
    'yok' => [fn () => null, 'Böyle bir kupon bulunamadı.'],
    'süresi dolmuş' => [fn () => Coupon::factory()->expired()->create(['code' => 'KOD']), 'Bu kuponun süresi dolmuş.'],
    'başlamamış' => [fn () => Coupon::factory()->create(['code' => 'KOD', 'starts_at' => now()->addDay()]), 'Bu kupon henüz başlamadı.'],
    'sepet yetersiz' => [fn () => Coupon::factory()->create(['code' => 'KOD', 'min_total' => 1500]), 'en az 1.500,00 TL'],
    'sınırı dolmuş' => [fn () => Order::factory()->paid()->for(Coupon::factory()->state(['code' => 'KOD', 'usage_limit' => 1]))->create(), 'kullanım sınırı dolmuş'],
]);

test('ödenmemiş sipariş kupon hakkını tüketmez', function () {
    Order::factory()->for(Coupon::factory()->state(['code' => 'KOD', 'usage_limit' => 1]))->create();

    Livewire::test(CartPage::class)->set('couponCode', 'KOD')->call('applyCoupon')->assertHasNoErrors();
});

test('uygulanan kupon sonradan geçersizleşirse indirim kalkar', function () {
    $coupon = Coupon::factory()->create(['code' => 'KOD', 'type' => CouponType::Amount, 'value' => 50, 'min_total' => 700]);
    $page = Livewire::test(CartPage::class)->call('setQuantity', CartItem::sole()->id, 2)
        ->set('couponCode', 'KOD')->call('applyCoupon')->assertSee('750,00 TL');

    $page->call('setQuantity', CartItem::sole()->id, 1)
        ->assertSee('en az 700,00 TL')
        ->assertDontSee('350,00 TL');

    $coupon->update(['min_total' => 0, 'ends_at' => now()->subMinute()]);
    Livewire::test(CartPage::class)->assertSee('Bu kuponun süresi dolmuş.');
});
