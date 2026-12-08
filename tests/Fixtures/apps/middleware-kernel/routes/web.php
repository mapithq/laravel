<?php

use Illuminate\Support\Facades\Route;

Route::get('/staff', fn () => 's')->middleware(['staff', 'auth', 'guest']);
