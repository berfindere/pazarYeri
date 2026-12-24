<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:api-login')->name('login');

    Route::get('categories', [CategoryController::class, 'index'])->name('categories');
    Route::get('products', [ProductController::class, 'index'])->name('products');
    Route::get('products/{product:slug}', [ProductController::class, 'show'])->name('products.show');

    Route::middleware(['auth:sanctum', 'verified'])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me'])->name('me');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('cart', [CartController::class, 'show'])->name('cart');
        Route::post('cart/items', [CartController::class, 'store'])->name('cart.store');
        Route::patch('cart/items/{item}', [CartController::class, 'update'])->whereNumber('item')->name('cart.update');
        Route::delete('cart/items/{item}', [CartController::class, 'destroy'])->whereNumber('item')->name('cart.destroy');

        Route::get('orders', [OrderController::class, 'index'])->name('orders');
        Route::get('orders/{order:order_number}', [OrderController::class, 'show'])->name('orders.show');
    });
});
