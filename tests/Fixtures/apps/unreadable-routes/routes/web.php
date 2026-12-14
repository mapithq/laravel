<?php

use Illuminate\Support\Facades\Route;

Route::view('/login', 'login')->name('login');

Route::domain(env('REPORTS_DOMAIN'))->name('reports.')->group(function () {
    Route::view('/login', 'reports-login')->name('login');
    Route::view('/reports', 'reports')->name('index');
});

Route::domain(env('REPORTS_DOMAIN', 'reports.example.test'))->group(function () {
    Route::view('/summary', 'summary')->name('reports.summary');
});

Route::domain(config('app.admin_domain'))->group(function () {
    Route::view('/users', 'users')->name('admin.users');
});

Route::domain($legacyDomain)->group(function () {
    Route::view('/audit', 'audit')->name('audit');
});

Route::domain(env('REPORTS_DOMAIN'))->group(function () {
    Route::domain('shop.example.test')->group(function () {
        Route::view('/inner', 'inner')->name('inner');
    });
    Route::view('/outer', 'outer')->name('outer');
});

Route::domain('{tenant}.example.test')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
});

Route::prefix(Locale::prefix())->group(function () {
    Route::view('/offers', 'offers')->name('offers');
    Route::prefix('v2')->group(function () {
        Route::view('/plans', 'plans')->name('plans');
    });
});

Route::prefix('{locale}')->group(function () {
    Route::prefix(env('SHOP_PREFIX', 'shop'))->group(function () {
        Route::view('/cart', 'cart')->name('cart');
    });
});

Route::group(['prefix' => Locale::prefix(), 'domain' => env('REPORTS_DOMAIN')], function () {
    Route::view('/mixed', 'mixed')->name('mixed');
});

Route::prefix(config('app.api_prefix'))->group(function () {
    Route::get('/status', fn () => 'ok')->name('status');
    Route::resource('invoices', 'InvoiceController')->only(['index']);
});

Route::prefix(Locale::prefix())->get('/chained', fn () => 'ok')->name('chained');

Route::prefix(Locale::prefix())->get('/tail', fn () => 'ok');
Route::prefix('a')->prefix(Locale::prefix())->get('/tail', fn () => 'ok');
