<?php

use App\Enums\SubOrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\OrderPlaced;

test('müşteri yalnızca kendi siparişlerini görür', function () {
    $item = OrderItem::factory()->for(SubOrder::factory()->for(Order::factory()->paid()))->create();
    $order = $item->subOrder->order;

    $this->actingAs($order->user)->get('/hesabim/siparislerim')->assertOk()->assertSee($order->order_number);
    $this->get(route('account.orders.show', $order))->assertOk()->assertSee($item->product_name);

    $this->actingAs(User::factory()->customer()->create());
    $this->get('/hesabim/siparislerim')->assertOk()->assertDontSee($order->order_number);
    $this->get(route('account.orders.show', $order))->assertForbidden();
});

test('sipariş e-postasında ürünler ve toplam yazar', function () {
    $item = OrderItem::factory()->for(SubOrder::factory()->for(Order::factory()->state(['total' => 1250.5])))->create(['product_name' => 'Kupa', 'quantity' => 2]);
    $order = $item->subOrder->order;

    $html = (string) (new OrderPlaced($order))->toMail($order->user)->render();

    expect($html)->toContain('Kupa x 2')->toContain('1.250,50 TL')->toContain('Saygılarımızla');
});

test('birden fazla satıcılı siparişin ayrıntısı her durumda açılır', function (SubOrderStatus $status) {
    $order = Order::factory()->paid()->create();
    SubOrder::factory()->count(2)->for($order)->has(OrderItem::factory()->count(2), 'items')
        ->create(['status' => $status, 'delivered_at' => $status === SubOrderStatus::Delivered ? now() : null]);

    $this->actingAs($order->user)->get(route('account.orders.show', $order))->assertOk();
    $this->actingAs($order->user)->get(route('account.orders'))->assertOk();
})->with(SubOrderStatus::cases());
