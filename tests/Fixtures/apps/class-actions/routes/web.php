<?php

use App\Filament\Pages\Reports;
use App\Http\Controllers\PingController;
use App\Http\Livewire\Settings;
use App\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', Dashboard::class)->name('dashboard');
Route::get('/settings', Settings::class);
Route::get('/reports', Reports::class);
Route::get('/ping', PingController::class);
