<?php

use App\Enums\PaymentStatus;
use App\Enums\SubOrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReturnRequest;
use App\Models\Seller;
use App\Models\SellerPayout;
use App\Models\SubOrder;
use App\Models\User;
use App\Services\Reports\OrderExporter;
use App\Services\Reports\SalesReport;
use Carbon\CarbonImmutable;

function deliveredItem(Seller $seller, float $price, float $commission, string $date, SubOrderStatus $status = SubOrderStatus::Delivered): OrderItem
{
    $subOrder = SubOrder::factory()->for($seller)->create(['status' => $status, 'delivered_at' => $date]);

    return OrderItem::factory()->for($subOrder)->create(['price' => $price, 'quantity' => 1, 'commission_amount' => $commission]);
}

test('toplam ciro ödenmiş siparişlerin toplamına birebir eşittir', function () {
    Order::factory()->paid()->create(['total' => 100.10]);
    Order::factory()->paid()->create(['total' => 250.25, 'created_at' => now()->subDays(3)]);
    Order::factory()->create(['total' => 999]);
    Order::factory()->create(['total' => 500, 'payment_status' => PaymentStatus::Refunded]);

    $report = app(SalesReport::class);

    expect($report->totalRevenue())->toBe('350.35')
        ->and($report->revenueOn(now()))->toBe('100.10')
        ->and($report->orderCountOn(now()))->toBe(1)
        ->and($report->dailyRevenue(30))->toHaveCount(30)
        ->and(round($report->dailyRevenue(30)->sum(), 2))->toBe(350.35);

    $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();
});

test('satıcı kazancı yalnızca teslim edilen ve iade edilmeyen ürünlerden oluşur', function () {
    $seller = Seller::factory()->create();
    deliveredItem($seller, 1000, 150, '2026-11-10');
    deliveredItem($seller, 500, 50, '2026-10-05');
    $returned = deliveredItem($seller, 300, 30, '2026-11-12');
    ReturnRequest::factory()->create(['order_item_id' => $returned->id, 'status' => 'approved']);
    deliveredItem($seller, 700, 70, '2026-11-15', SubOrderStatus::Shipped);
    deliveredItem(Seller::factory()->create(), 900, 90, '2026-11-15');

    $this->artisan('payouts:generate 2026-11')->assertSuccessful();

    expect(SellerPayout::query()->whereBelongsTo($seller)->sole())
        ->period->toBe('2026-11')->gross->toBe('1000.00')->commission->toBe('150.00')->net->toBe('850.00');

    $this->actingAs($seller->user)->get('/satici')->assertOk()
        ->assertSee('1.500,00 TL')->assertSee('1.300,00 TL')->assertSee('Kasım 2026')->assertDontSee('900,00 TL');
});

test('ödenmiş hakediş yeniden hesaplanmaz, aynı ay ikinci kez oluşmaz', function () {
    $seller = Seller::factory()->create();
    deliveredItem($seller, 1000, 100, '2026-11-10');
    $this->artisan('payouts:generate 2026-11');
    SellerPayout::sole()->update(['paid_at' => now()]);

    deliveredItem($seller, 500, 50, '2026-11-20');
    $this->artisan('payouts:generate 2026-11');

    expect(SellerPayout::sole()->gross)->toBe('1000.00');
});

test('hakediş komutu varsayılan olarak geçen ayı alır', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-15'));
    deliveredItem(Seller::factory()->create(), 1000, 100, '2026-11-30 23:00');

    $this->artisan('payouts:generate')->assertSuccessful();

    expect(SellerPayout::sole()->period)->toBe('2026-11');
});

test('dışa aktarılan dosyada formül çalışmaz', function () {
    Order::factory()->paid()->for(User::factory()->state(['name' => '=HYPERLINK("x")']))->create(['total' => 1234.5]);

    $csv = file_get_contents(app(OrderExporter::class)->export(Order::query(), 'csv'));

    expect($csv)->toContain("'=HYPERLINK")->toContain('1234.5')->toContain('Sipariş no');
});
