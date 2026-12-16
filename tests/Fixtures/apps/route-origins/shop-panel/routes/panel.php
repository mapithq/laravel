<?php

use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('orders', [OrderController::class, 'index'])->name('panel.orders.index');
Route::get('orders/{order}', [OrderController::class, 'show'])->name('panel.orders.show');
