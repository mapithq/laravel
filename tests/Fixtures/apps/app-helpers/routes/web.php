<?php

use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::name('panel.')->prefix('panel')->group(function () {
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::put('orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::get('orders/{order}/row', [OrderController::class, 'row'])->name('orders.row');
    Route::get('orders/{order}/bare', [OrderController::class, 'bare'])->name('orders.bare');
    Route::get('orders/{order}/config', [OrderController::class, 'configured'])->name('orders.config');
    Route::get('orders/{order}/guard', [OrderController::class, 'guarded'])->name('orders.guard');
    Route::get('orders/{order}/dynamic', [OrderController::class, 'dynamic'])->name('orders.dynamic');
    Route::get('orders/{order}/decoys', [OrderController::class, 'decoys'])->name('orders.decoys');
    Route::get('orders/{order}/pair', [OrderController::class, 'pair'])->name('orders.pair');
    Route::get('orders/{order}/legacy', [OrderController::class, 'legacy'])->name('orders.legacy');
});
