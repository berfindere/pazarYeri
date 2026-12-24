<?php

use App\Enums\ProductStatus;
use App\Filament\Resources\Banners\Pages\ManageBanners;
use App\Filament\Resources\Coupons\Pages\ManageCoupons;
use App\Filament\Resources\Orders\Pages\ManageOrders;
use App\Filament\Resources\Products\Pages\ManageProducts;
use App\Filament\Resources\SellerPayouts\Pages\ManageSellerPayouts;
use App\Filament\Resources\Sellers\Pages\ManageSellers;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Seller;
use App\Models\SellerPayout;
use App\Models\SubOrder;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('bütün yönetim ekranları açılır', function (string $page) {
    OrderItem::factory()->create();
    Review::factory()->create();
    Coupon::factory()->create();
    Banner::factory()->create();
    SellerPayout::factory()->create();
    Product::factory()->has(ProductVariant::factory(), 'variants')->create();

    $this->get("/admin/{$page}")->assertOk()->assertSee(config('app.name'));
})->with(['', 'kullanicilar', 'saticilar', 'kategoriler', 'markalar', 'urunler', 'siparisler', 'kuponlar', 'bannerlar', 'yorumlar', 'hakedisler']);

test('admin kupon ekler, kod büyük harfe çevrilir', function () {
    Livewire::test(ManageCoupons::class)
        ->callAction('create', ['code' => 'yaz20', 'type' => 'percent', 'value' => 20, 'min_total' => 0])
        ->assertHasNoFormErrors();
    expect(Coupon::sole()->code)->toBe('YAZ20');

    Livewire::test(ManageCoupons::class)
        ->callAction('create', ['code' => 'FAZLA', 'type' => 'percent', 'value' => 120, 'min_total' => 0])
        ->assertHasFormErrors(['value']);
});

test('admin banner görseli yükler', function () {
    Storage::fake('public');

    Livewire::test(ManageBanners::class)
        ->callAction('create', ['title' => 'Kış indirimi', 'url' => '/kategori/giyim', 'image' => UploadedFile::fake()->image('b.jpg', 1600, 480), 'sort' => 1, 'is_active' => true])
        ->assertHasNoFormErrors();

    Storage::disk('public')->assertExists(Banner::sole()->image);
});

test('admin ürünü satıştan kaldırır', function () {
    $product = Product::factory()->has(ProductVariant::factory(), 'variants')->create();

    Livewire::test(ManageProducts::class)->call('updateTableColumnState', 'is_active', (string) $product->id, false);

    expect($product->refresh()->status)->toBe(ProductStatus::Passive);
});

test('admin satıcıya özel komisyon oranı verir', function () {
    $seller = Seller::factory()->create();

    Livewire::test(ManageSellers::class)->callTableAction('edit', $seller, ['commission_rate' => 7.5])->assertHasNoFormErrors();

    expect($seller->refresh()->commission_rate)->toBe('7.50');
});

test('admin hakedişi ödendi işaretler', function () {
    $payout = SellerPayout::factory()->create();

    Livewire::test(ManageSellerPayouts::class)->callTableAction('markAsPaid', $payout);

    expect($payout->refresh()->paid_at)->not->toBeNull();
});

test('admin sipariş detayında bütün satıcıları görür', function () {
    $order = Order::factory()->paid()->create();
    $subOrders = SubOrder::factory()->count(2)->for($order)->has(OrderItem::factory()->count(2), 'items')->create();

    Livewire::test(ManageOrders::class)
        ->mountTableAction('view', $order)
        ->assertMountedActionModalSee([$order->order_number, ...$subOrders->map(fn (SubOrder $subOrder) => $subOrder->seller->store_name)]);
});

test('siparişler Excel ve CSV olarak indirilir', function (string $format) {
    OrderItem::factory()->create();

    Livewire::test(ManageOrders::class)
        ->callTableAction("export-{$format}")
        ->assertFileDownloaded('siparisler-'.now()->format('Y-m-d').".{$format}");
})->with(['xlsx', 'csv']);

test('marka silinince ürünü kalır', function () {
    $product = Product::factory()->create();

    Brand::query()->whereKey($product->brand_id)->delete();

    expect($product->refresh()->brand_id)->toBeNull();
});
