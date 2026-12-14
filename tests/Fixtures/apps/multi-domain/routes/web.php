<?php

use Illuminate\Support\Facades\Route;

Route::view('/login', 'login');
Route::view('/about', 'about');
Route::view('/contact-us', 'contact');
Route::view('/faq', 'faq');
Route::view('/help', 'help');

Route::domain('shop.example.test')->prefix('{locale}/v2')->group(function () {
    Route::view('/products', 'v2.products');
    Route::view('/contact-us', 'v2.contact');
});

Route::domain('shop.example.test')->group(function () {
    Route::view('/help', 'shop.help');
});

Route::domain('admin.example.test')->group(function () {
    Route::view('/login', 'admin.login');
    Route::view('/users', 'admin.users');
});

Route::domain(env('REPORTS_DOMAIN'))->group(function () {
    Route::view('/reports', 'reports');
    Route::view('/login', 'reports-login');
});

Route::domain('{tenant}.example.test')->group(function () {
    Route::view('/dashboard', 'dashboard');
});

Route::prefix(app_locale_prefix())->group(function () {
    Route::view('/offers', 'offers');
});

Route::prefix(config('shop.prefix'))->group(function () {
    Route::view('/settings', 'settings');
});
