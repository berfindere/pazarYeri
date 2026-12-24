<?php

use App\Enums\SubOrderStatus;
use App\Filament\Resources\Reviews\Pages\ManageReviews;
use App\Livewire\Storefront\ProductReviews;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\SubOrder;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->product = Product::factory()->has(ProductVariant::factory(), 'variants')->create();
    $this->customer = User::factory()->customer()->create(['name' => 'Ayşe Nur Yalnızcabu']);
    $this->subOrder = SubOrder::factory()->for(Order::factory()->paid()->for($this->customer))->delivered()->create();
    OrderItem::factory()->for($this->subOrder)->create(['variant_id' => $this->product->variants->sole()->id]);
});

test('satın almayan ve misafir yorum formunu göremez', function () {
    $url = route('products.show', $this->product);

    $this->get($url)->assertOk()->assertDontSee('data-test="review-form"', false);
    $this->actingAs(User::factory()->customer()->create())->get($url)->assertDontSee('data-test="review-form"', false);
    $this->actingAs($this->customer)->get($url)->assertSee('data-test="review-form"', false);
});

test('ürün teslim edilmeden yorum yazılamaz', function () {
    $this->subOrder->update(['status' => SubOrderStatus::Shipped]);

    Livewire::actingAs($this->customer)->test(ProductReviews::class, ['product' => $this->product])
        ->assertDontSee('nasıl buldunuz')
        ->set('rating', '5')->call('submit')->assertForbidden();
});

test('yorum admin onayından sonra görünür ve ortalamaya girer', function () {
    Livewire::actingAs($this->customer)->test(ProductReviews::class, ['product' => $this->product])
        ->call('submit')->assertHasErrors('rating')
        ->set(['rating' => '4', 'comment' => 'Çok kullanışlı'])->call('submit')->assertHasNoErrors()
        // Aynı satın alma için ikinci kez yazılamaz
        ->assertDontSee('nasıl buldunuz')
        ->assertDontSee('Çok kullanışlı');

    Livewire::actingAs(User::factory()->admin()->create())->test(ManageReviews::class)->callTableAction('approve', Review::sole());

    $this->get(route('products.show', $this->product))->assertSee('Çok kullanışlı')->assertSee('Ayşe Nur Y.')->assertDontSee('Yalnızcabu')->assertSee('4,0');
});

test('admin olmayan yorum onaylayamaz', function () {
    Livewire::actingAs($this->customer)->test(ManageReviews::class)->assertForbidden();
});
