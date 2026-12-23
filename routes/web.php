<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SellerDashboardController;
use App\Livewire\Admin\Categories;
use App\Livewire\Storefront\CategoryPage;
use App\Livewire\Storefront\ProductPage;
use Illuminate\Support\Facades\Route;

// Vitrin
Route::get('/', HomeController::class)->name('home');
Route::livewire('kategori/{category:slug}', CategoryPage::class)->name('categories.show');
Route::livewire('urun/{product:slug}', ProductPage::class)->name('products.show');
Route::view('arama', 'storefront.search')->name('search');
Route::view('sepet', 'storefront.cart')->name('cart');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardRedirectController::class)->name('dashboard');
    Route::view('hesabim', 'account.dashboard')->name('account.dashboard');
});

Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::livewire('kategoriler', Categories::class)->name('categories');
});

Route::middleware(['auth', 'verified', 'role:seller', 'approved.seller'])->prefix('satici')->name('seller.')->group(function () {
    Route::get('/', SellerDashboardController::class)->name('dashboard');
});

require __DIR__.'/settings.php';
