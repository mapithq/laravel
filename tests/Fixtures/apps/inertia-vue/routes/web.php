<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'Home')->name('home');
Route::inertia('/about', 'About', ['team' => 'core'])->name('about');
Route::inertia('/terms', 'Legal/Terms');
Route::inertia('/status', config('app.status_page'));
Route::get('/billing', function () {
    return Inertia::render('Billing', ['plan' => 'pro']);
})->name('billing');

Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
Route::get('/orders/archive', [OrderController::class, 'archive'])->name('orders.archive');
Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');

Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
Route::get('/account/billing', [AccountController::class, 'billing'])->name('account.billing');
Route::get('/account/export', [AccountController::class, 'export'])->name('account.export');
Route::get('/account/tab', [AccountController::class, 'tab'])->name('account.tab');
Route::put('/account', [AccountController::class, 'update'])->name('account.update');
Route::get('/orders/{order}/invoice', fn () => response('invoice'))->name('orders.invoice');
Route::inertia('/dashboard', 'Dashboard')->name('dashboard');
