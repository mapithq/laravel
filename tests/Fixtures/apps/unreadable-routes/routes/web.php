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

Route::prefix(Locale::prefix())->get('/', fn () => 'home');
Route::prefix(Locale::prefix())->get('/shared', [\Mapit\Tests\Support\Runtime\RuntimeController::class, 'index'])->name('shared');
Route::prefix(Locale::prefix())->get('/vendor-thing', [\Illuminate\Routing\Controller::class, 'getMiddleware'])->name('vendor.thing');

Route::domain(null)->prefix(null)->group(function () {
    Route::view('/nulls', 'nulls')->name('nulls');
});
Route::group(['prefix' => null, 'domain' => null], function () {
    Route::view('/nulls-array', 'nulls')->name('nulls.array');
});

Route::inertia('/home', 'Home')->name('home');
Route::redirect('/old-offers', '/fr/offers');

Route::prefix(Locale::prefix())->get('/ctl', [\Mapit\Tests\Support\Runtime\RuntimeController::class, 'index']);

Route::prefix(config('admin.prefix'))->group(function () {
    Route::view('/settings', 'admin-settings')->name('admin.settings');
});
Route::prefix(config('account.prefix'))->group(function () {
    Route::view('/settings', 'account-settings')->name('account.settings');
});

Route::domain(env('FIRST_DOMAIN'))->group(function () {
    Route::view('/panel', 'first-panel')->name('first.panel');
});
Route::domain(env('SECOND_DOMAIN'))->group(function () {
    Route::view('/panel', 'second-panel')->name('second.panel');
});

Route::redirect('/old-settings', '/{config(admin.prefix)}/settings');

Route::prefix(config('shop/prefix'))->get('/slash', fn () => 'ok')->name('slash');
Route::domain(env('A/B'))->group(function () {
    Route::view('/slashed', 'slashed')->name('slashed');
});
Route::prefix(Locale::prefix())->get('/clos', fn () => 'ok')->name('clos');
