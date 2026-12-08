<?php

use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
Route::get('/dynamic', [PostController::class, 'dynamic']);
Route::get('/sync', function () {
    event(new \App\Events\PostPublished);
});
Route::post('/posts/{post}/archive', [PostController::class, 'archive']);
Route::post('/fees/activate', [PostController::class, 'activate']);
