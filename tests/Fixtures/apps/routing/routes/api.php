<?php

use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/status', [PageController::class, 'about'])->name('api.status');
