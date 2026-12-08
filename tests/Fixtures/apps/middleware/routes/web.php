<?php

use App\Http\Middleware\TrackVisit;
use Illuminate\Support\Facades\Route;

Route::get('/admin', fn () => 'a')->middleware(['admin', 'backoffice']);
Route::get('/reports', fn () => 'r')->middleware(['reports', TrackVisit::class, 'unknown.alias']);
Route::get('/posts/{post}', fn () => 'p')->middleware('can:update,post');
Route::get('/posts', fn () => 'l')->middleware(['can:create,App\Models\Post', \Spatie\Permission\Middleware\RoleMiddleware::class.':editor|author,web']);
Route::get('/publish', fn () => 'x')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class.':publish');
Route::get('/mystery', fn () => 'm')->middleware('role:boss');
