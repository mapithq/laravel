<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/health', fn () => response()->json(['status' => 'ok']))->name('health');

Route::resource('products', ProductController::class)->only(['index', 'show']);

Route::prefix('shop')->middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
});
