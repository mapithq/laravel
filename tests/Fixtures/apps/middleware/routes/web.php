<?php

use App\Http\Middleware\TrackVisit;
use Illuminate\Support\Facades\Route;

Route::get('/admin', fn () => 'a')->middleware(['admin', 'backoffice']);
Route::get('/reports', fn () => 'r')->middleware(['reports', TrackVisit::class, 'unknown.alias']);
