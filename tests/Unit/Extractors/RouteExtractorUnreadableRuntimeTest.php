<?php

use Illuminate\Support\Facades\Route;
use Mapit\Extractors\RouteExtractor;
use Mapit\Graph\Graph;
use Mapit\Routes\RuntimeRouteReader;
use Mapit\Support\ProjectFiles;

/*
 * Runtime mode against the `unreadable-routes` fixture (ADR 0034): the booted router has the env domain
 * resolved and the prefix of this machine; the static route gives the id its spelling, and its file and line.
 */

/** Registers what the fixture's routes become in a booted app: the env domain has a value here, the prefix is `fr`. */
function bootUnreadableRoutes(): Graph
{
    Route::view('/login', 'login')->name('login');
    Route::domain('reports.example.test')->name('reports.')->group(function () {
        Route::view('/login', 'reports-login')->name('login');
        Route::view('/reports', 'reports')->name('index');
    });
    Route::name('reports.')->group(function () {
        // `REPORTS_DOMAIN` is empty on this machine: a route with no domain
        Route::view('/summary', 'summary')->name('summary');
    });
    Route::prefix('fr')->group(function () {
        Route::view('/offers', 'offers')->name('offers');
        Route::prefix('v2')->group(fn () => Route::view('/plans', 'plans')->name('plans'));
    });
    Route::get('/a/b/tail', fn () => 'ok');

    $fixture = __DIR__.'/../../Fixtures/apps/unreadable-routes';
    $graph = new Graph;
    (new RouteExtractor(new RuntimeRouteReader(app()->make('router'), dirname($fixture))))->extract(ProjectFiles::for($fixture), $graph);

    return $graph;
}

it('gives an env domain the same id in runtime mode as in static mode, and keeps the static line', function () {
    $graph = bootUnreadableRoutes();

    expect($graph->node('route:GET:env(REPORTS_DOMAIN)/login'))->not->toBeNull()
        ->and($graph->node('route:GET:env(REPORTS_DOMAIN)/login')->line)->toBe(8)
        ->and($graph->node('route:GET:env(REPORTS_DOMAIN)/login')->meta)->toMatchArray(['domain' => 'env(REPORTS_DOMAIN)', 'domain_source' => 'env:REPORTS_DOMAIN'])
        ->and($graph->node('route:GET:reports.example.test/login'))->toBeNull()
        ->and($graph->node('route:GET:/login')->line)->toBe(5);
});

it('matches an env domain route that has no domain at run time, when it is the only fit', function () {
    $graph = bootUnreadableRoutes();

    expect($graph->node('route:GET:env(REPORTS_DOMAIN)/summary'))->not->toBeNull()
        ->and($graph->node('route:GET:/summary'))->toBeNull();
});

it('gives a route with an unreadable prefix its static id, not the prefix of this machine', function () {
    $graph = bootUnreadableRoutes();

    expect($graph->node('route:GET:/{?}/offers'))->not->toBeNull()
        ->and($graph->node('route:GET:/{?}/offers')->meta)->toMatchArray(['uri_unreadable' => true, 'prefix_source' => 'expression'])
        ->and($graph->node('route:GET:/{?}/offers')->line)->toBe(36)
        ->and($graph->node('route:GET:/{?}/v2/plans'))->not->toBeNull()
        ->and($graph->node('route:GET:/fr/offers'))->toBeNull()
        ->and($graph->node('route:GET:/fr/v2/plans'))->toBeNull();
});

it('keeps the booted route as it is when two static routes fit it', function () {
    $graph = bootUnreadableRoutes();

    $tail = $graph->node('route:GET:/a/b/tail');
    expect($tail)->not->toBeNull()->and($tail->meta)->not->toHaveKey('uri_unreadable')
        ->and($tail->file)->toBeNull();
});
