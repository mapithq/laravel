<?php

use App\Http\Controllers\Admin\CommentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], '/contact', [PageController::class, 'contact'])->name('contact');
Route::any('/ping', fn () => 'pong');
Route::get('/about', 'PageController@about');
Route::get('/reports', [ReportController::class, 'index'])
    ->name('reports.index')
    ->middleware(['auth', 'throttle:60,1']);
Route::get('/dynamic/'.$slug, [PageController::class, 'about']);

Route::controller(PageController::class)->group(function () {
    Route::post('/submit', 'submit')->name('submit');
});

Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
    Route::apiResource('users', UserController::class)->except(['destroy']);
    Route::get('/inherited', [ReportController::class, 'inherited']);
    Route::group(['prefix' => 'nested', 'as' => 'nested.', 'middleware' => ['can:update,post']], function () {
        Route::get('/deep', [PageController::class, 'about'])->name('deep')->withoutMiddleware('auth');
    });
});

Route::resource('users.comments', CommentController::class)->only(['index', 'show']);

Route::domain('{account}.example.com')->group(function () {
    Route::get('/dashboard', [PageController::class, 'about']);
});

Route::middleware('guest')->group(base_path('routes/auth.php'));

Route::view('/welcome', 'welcome')->name('welcome');
Route::view('/docs/start', 'docs.start', ['section' => 'start']);
Route::redirect('/home', '/about');
Route::permanentRedirect('/old-contact', '/contact');
Route::redirect('/go-away', 'https://example.com/away', 301);
Route::redirect('/legacy', '/not-registered');

Route::singleton('profile', ProfileController::class)->creatable();
Route::apiResources([
    'posts' => PostController::class,
    'tags' => TagController::class,
], ['only' => ['index', 'show']]);
