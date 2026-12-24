<?php

use App\Actions\Order\UpdateSubOrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubOrderStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Livewire\Seller\OrderDetail;
use App\Livewire\Seller\Orders;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\SubOrderStatusChanged;
use App\Payments\PaymentException;
use App\Payments\PaymentGateway;
use App\Payments\SimulatorGateway;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/**
 * Ödenmiş bir siparişin tek satıcılı alt siparişi.
 */
function paidSubOrder(SubOrderStatus $status = SubOrderStatus::Pending, array $order = [], string $provider = 'simulator'): SubOrder
{
    $order = Order::factory()->paid()->create(['subtotal' => 1000, 'total' => 1000, ...$order]);
    Payment::factory()->for($order)->create(['provider' => $provider, 'amount' => $order->total]);
    $subOrder = SubOrder::factory()->for($order)->create(['status' => $status, 'subtotal' => 400, 'shipping' => 50]);
    OrderItem::factory()->for($subOrder)->create([
        'variant_id' => ProductVariant::factory()->create(['stock' => 5])->id, 'price' => 200, 'quantity' => 2,
    ]);

    return $subOrder;
}

test('satıcı siparişi onaylar, kargolar ve teslim eder; müşteri her adımda haber alır', function () {
    Notification::fake();
    $subOrder = paidSubOrder();

    $page = Livewire::actingAs($subOrder->seller->user)->test(OrderDetail::class, ['subOrder' => $subOrder])
        ->call('prepare')->assertSee('Hazırlanıyor')
        ->call('ship')->assertHasErrors(['cargoCompany', 'trackingNumber'])
        ->set(['cargoCompany' => 'Örnek Kargo', 'trackingNumber' => 'TK123'])
        ->call('ship')->assertHasNoErrors()->assertSee('TK123');

    $page->call('deliver');

    expect($subOrder->refresh())
        ->status->toBe(SubOrderStatus::Delivered)
        ->cargo_company->toBe('Örnek Kargo')
        ->delivered_at->not->toBeNull();

    Notification::assertSentToTimes($subOrder->order->user, SubOrderStatusChanged::class, 3);
});

test('geçersiz durum geçişi engellenir', function (SubOrderStatus $from, SubOrderStatus $to) {
    Notification::fake();
    $subOrder = paidSubOrder($from);

    expect(fn () => app(UpdateSubOrderStatus::class)->handle($subOrder, $to))->toThrow(InvalidStatusTransitionException::class);

    expect($subOrder->refresh()->status)->toBe($from);
    Notification::assertNothingSent();
})->with([
    'teslim edilen geri alınamaz' => [SubOrderStatus::Delivered, SubOrderStatus::Preparing],
    'onaysız kargolanamaz' => [SubOrderStatus::Pending, SubOrderStatus::Shipped],
    'kargodaki iptal edilemez' => [SubOrderStatus::Shipped, SubOrderStatus::Cancelled],
    'iptal edilen canlandırılamaz' => [SubOrderStatus::Cancelled, SubOrderStatus::Pending],
]);

test('iptalde stok geri gelir ve satıcının payı iade edilir', function () {
    // 1000 TL'lik siparişte %10 kupon; bu satıcının ürünleri 400 TL, kargosu 50 TL
    $subOrder = paidSubOrder(order: ['subtotal' => 1000, 'discount' => 100, 'shipping' => 50, 'total' => 950]);

    app(UpdateSubOrderStatus::class)->handle($subOrder, SubOrderStatus::Cancelled);

    $payment = $subOrder->order->payments()->sole();
    expect($subOrder->items->sole()->variant->refresh()->stock)->toBe(7)
        ->and($payment->refunded_amount)->toBe('410.00')
        ->and($payment->status)->toBe(PaymentStatus::Paid);
});

test('siparişin tamamı iptal edilince ödeme iade edildi olur', function () {
    $subOrder = paidSubOrder(order: ['subtotal' => 400, 'shipping' => 50, 'total' => 450]);

    app(UpdateSubOrderStatus::class)->handle($subOrder, SubOrderStatus::Cancelled);

    expect($subOrder->order->refresh()->payment_status)->toBe(PaymentStatus::Refunded);
});

test('para iade edilemezse sipariş iptal edilmez', function () {
    $gateway = Mockery::mock(SimulatorGateway::class)->makePartial();
    $gateway->shouldReceive('refundPartially')->once()->andReturnFalse();
    app()->instance(PaymentGateway::class, $gateway);
    $subOrder = paidSubOrder(provider: 'iyzico');

    expect(fn () => app(UpdateSubOrderStatus::class)->handle($subOrder, SubOrderStatus::Cancelled))->toThrow(PaymentException::class);

    expect($subOrder->refresh()->status)->toBe(SubOrderStatus::Pending)
        ->and($subOrder->items->sole()->variant->stock)->toBe(5);
});

test('satıcı başkasının siparişini göremez ve değiştiremez', function () {
    $subOrder = paidSubOrder();
    $this->actingAs(Seller::factory()->create()->user);

    $this->get(route('seller.orders.show', $subOrder))->assertForbidden();
    Livewire::test(Orders::class)->assertDontSee($subOrder->order->order_number);
});

test('bildirim sitede görünür ve açılınca okundu olur', function () {
    $subOrder = paidSubOrder();
    $user = $subOrder->order->user;
    $user->markEmailAsVerified();

    app(UpdateSubOrderStatus::class)->handle($subOrder, SubOrderStatus::Preparing);

    $notification = $user->unreadNotifications()->sole();
    $this->actingAs($user)->get('/hesabim/bildirimler')->assertOk()->assertSee('siparişinizi hazırlıyor');
    $this->get(route('account.notifications.open', $notification->id))->assertRedirect(route('account.orders.show', $subOrder->order));
    expect($user->unreadNotifications()->count())->toBe(0);

    $this->actingAs(User::factory()->create())->get(route('account.notifications.open', $notification->id))->assertNotFound();
});
