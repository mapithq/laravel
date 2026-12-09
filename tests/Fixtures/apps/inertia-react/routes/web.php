<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Home')->name('home');

Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
Route::get('/orders/{order}/invoice', fn () => response('invoice'))->name('orders.invoice');

Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
Route::put('/account', [AccountController::class, 'update'])->name('account.update');
Route::inertia('/account/billing', 'Account/Billing')->name('account.billing');
Route::inertia('/dashboard', 'Dashboard')->name('dashboard');
