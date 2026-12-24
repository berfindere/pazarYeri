<?php

use App\Enums\ReturnStatus;
use App\Enums\SubOrderStatus;
use App\Livewire\Account\ReturnItem;
use App\Livewire\Seller\Returns;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\ReturnRequested;
use App\Notifications\ReturnReviewed;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();

    $order = Order::factory()->paid()->create(['subtotal' => 500, 'discount' => 50, 'total' => 450]);
    Payment::factory()->for($order)->create(['provider' => 'simulator', 'amount' => 450]);
    $this->subOrder = SubOrder::factory()->for($order)->delivered()->create(['subtotal' => 500]);
    [$this->item, $this->other] = collect([200, 300])->map(fn (int $price) => OrderItem::factory()->for($this->subOrder)->create([
        'variant_id' => ProductVariant::factory()->create(['stock' => 0])->id, 'price' => $price, 'quantity' => 1,
    ]))->all();
    $this->customer = $order->user;
    $this->seller = $this->subOrder->seller->user;
});

function requestReturn(User $user, OrderItem $item)
{
    return Livewire::actingAs($user)->test(ReturnItem::class, ['item' => $item])->set('reason', 'Ürün beklediğim gibi değil.')->call('submit');
}

test('müşteri iade ister, satıcı onaylar, para ve stok geri döner', function () {
    requestReturn($this->customer, $this->item)->assertHasNoErrors()->assertSee('Beklemede');
    Notification::assertSentTo($this->seller, ReturnRequested::class);

    $request = $this->item->returnRequest()->sole();
    // 200 TL'nin %10 kupon payı düşülür
    expect($request->refund_amount)->toBe('180.00');

    $page = Livewire::actingAs($this->seller)->test(Returns::class)->assertSee($this->item->product_name);
    $page->call('approve', $request->id);
    $page->call('approve', $request->id);

    expect($request->refresh()->status)->toBe(ReturnStatus::Approved)
        ->and($this->item->variant->refresh()->stock)->toBe(1)
        ->and($this->subOrder->order->payments()->sole()->refunded_amount)->toBe('180.00')
        ->and($this->subOrder->refresh()->status)->toBe(SubOrderStatus::Delivered);
    Notification::assertSentToTimes($this->customer, ReturnReviewed::class, 1);

    // İkinci ürün de iade edilince sipariş "İade" olur
    requestReturn($this->customer, $this->other);
    Livewire::actingAs($this->seller)->test(Returns::class)->call('approve', $this->other->returnRequest()->sole()->id);
    expect($this->subOrder->refresh()->status)->toBe(SubOrderStatus::Returned);
});

test('reddedilen iadede para ve stok değişmez', function () {
    requestReturn($this->customer, $this->item);

    Livewire::actingAs($this->seller)->test(Returns::class)->call('reject', $this->item->returnRequest()->sole()->id);

    expect($this->item->returnRequest()->sole()->status)->toBe(ReturnStatus::Rejected)
        ->and($this->item->variant->refresh()->stock)->toBe(0)
        ->and($this->subOrder->order->payments()->sole()->refunded_amount)->toBe('0.00');
});

test('iade yalnızca teslimden sonraki 14 günde istenebilir', function () {
    $this->subOrder->update(['delivered_at' => now()->subDays(15)]);
    requestReturn($this->customer, $this->item)->assertForbidden();

    $this->subOrder->update(['delivered_at' => now()->subDays(13)]);
    requestReturn($this->customer, $this->item->fresh())->assertHasNoErrors();
});

test('teslim edilmemiş ürün, başkasının ürünü ve ikinci talep reddedilir', function () {
    requestReturn(User::factory()->create(), $this->item)->assertForbidden();

    requestReturn($this->customer, $this->item);
    requestReturn($this->customer, $this->item->fresh())->assertForbidden();

    $this->subOrder->update(['status' => SubOrderStatus::Shipped]);
    requestReturn($this->customer, $this->other->fresh())->assertForbidden();
});

test('satıcı başkasının iade talebini sonuçlandıramaz', function () {
    requestReturn($this->customer, $this->item);

    Livewire::actingAs(Seller::factory()->create()->user)->test(Returns::class)
        ->assertDontSee($this->item->product_name)
        ->call('approve', $this->item->returnRequest()->sole()->id)
        ->assertForbidden();
});
