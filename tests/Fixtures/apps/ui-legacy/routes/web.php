<?php

use App\Http\Controllers\OrderController;
use App\Livewire\OrderNotes;
use Illuminate\Support\Facades\Route;

Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
Route::post('/orders/{order}/approve', [OrderController::class, 'approve'])->name('orders.approve');
Route::get('/notes', OrderNotes::class)->name('notes');
