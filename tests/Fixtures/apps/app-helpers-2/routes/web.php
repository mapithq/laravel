<?php

use Illuminate\Support\Facades\Route;

Route::name('panel.')->prefix('panel')->group(function () {
    Route::get('orders', fn () => 'orders')->name('orders.index');
    Route::get('orders/{order}', fn () => 'order')->name('orders.show');
    Route::put('orders/{order}', fn () => 'order')->name('orders.update');
});
