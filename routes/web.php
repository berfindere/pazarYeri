<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SearchSuggestionController;
use App\Http\Controllers\SellerDashboardController;
use App\Livewire\Account\Addresses;
use App\Livewire\Account\SellerApplication;
use App\Livewire\Admin\Categories;
use App\Livewire\Admin\Reviews;
use App\Livewire\Admin\Sellers;
use App\Livewire\Seller\OrderDetail;
use App\Livewire\Seller\Orders;
use App\Livewire\Seller\ProductEditor;
use App\Livewire\Seller\Products;
use App\Livewire\Seller\Returns;
use App\Livewire\Storefront\CartPage;
use App\Livewire\Storefront\CategoryPage;
use App\Livewire\Storefront\Checkout;
use App\Livewire\Storefront\ProductPage;
use App\Livewire\Storefront\SearchPage;
use App\Livewire\Storefront\StorePage;
use Illuminate\Support\Facades\Route;

// Vitrin
Route::get('/', HomeController::class)->name('home');
Route::livewire('kategori/{category:slug}', CategoryPage::class)->name('categories.show');
Route::livewire('urun/{product:slug}', ProductPage::class)->name('products.show');
Route::livewire('magaza/{seller:slug}', StorePage::class)->name('stores.show');
Route::livewire('arama', SearchPage::class)->name('search');
Route::get('arama/oneriler', SearchSuggestionController::class)->middleware('throttle:60,1')->name('search.suggestions');
Route::livewire('sepet', CartPage::class)->name('cart');
Route::view('mesafeli-satis-sozlesmesi', 'storefront.contract')->name('contract');

// iyzico'nun dönüşü: oturum ve CSRF olmadan çalışır (bkz. CheckoutController::callback)
Route::post('odeme/donus', [CheckoutController::class, 'callback'])
    ->withoutMiddleware('web')
    ->middleware('throttle:60,1')
    ->name('checkout.callback');

if (config('shop.payment.driver') === 'simulator' && ! app()->isProduction()) {
    Route::get('odeme/deneme/{token}', [CheckoutController::class, 'simulator'])->name('checkout.simulator');
    Route::post('odeme/deneme/{token}', [CheckoutController::class, 'simulate']);
}

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardRedirectController::class)->name('dashboard');
    Route::view('hesabim', 'account.dashboard')->name('account.dashboard');
    Route::livewire('odeme', Checkout::class)->name('checkout');
    Route::get('odeme/sonuc/{attempt:idempotency_key}', [CheckoutController::class, 'result'])->name('checkout.result');
    Route::get('hesabim/siparislerim', [OrderController::class, 'index'])->name('account.orders');
    Route::get('hesabim/siparislerim/{order:order_number}', [OrderController::class, 'show'])->name('account.orders.show');
    Route::get('hesabim/bildirimler', [NotificationController::class, 'index'])->name('account.notifications');
    Route::get('hesabim/bildirimler/{id}', [NotificationController::class, 'open'])->whereUuid('id')->name('account.notifications.open');
    Route::post('hesabim/bildirimler/okundu', [NotificationController::class, 'readAll'])->name('account.notifications.read');
    Route::livewire('hesabim/adresler', Addresses::class)->name('account.addresses');
    Route::get('hesabim/favoriler', [FavoriteController::class, 'index'])->name('account.favorites');
    Route::post('favoriler/{product:id}', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::livewire('hesabim/satici-basvurusu', SellerApplication::class)->name('seller.apply');
});

Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::livewire('kategoriler', Categories::class)->name('categories');
    Route::livewire('saticilar', Sellers::class)->name('sellers');
    Route::livewire('yorumlar', Reviews::class)->name('reviews');
});

Route::middleware(['auth', 'verified', 'role:seller', 'approved.seller'])->prefix('satici')->name('seller.')->group(function () {
    Route::get('/', SellerDashboardController::class)->name('dashboard');
    Route::livewire('urunler', Products::class)->name('products');
    Route::livewire('urunler/yeni', ProductEditor::class)->name('products.create');
    Route::livewire('urunler/{product}/duzenle', ProductEditor::class)->name('products.edit');
    Route::livewire('siparisler', Orders::class)->name('orders');
    Route::livewire('siparisler/{subOrder}', OrderDetail::class)->name('orders.show');
    Route::livewire('iadeler', Returns::class)->name('returns');
});

require __DIR__.'/settings.php';
