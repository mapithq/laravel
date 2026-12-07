<?php

use AbdullahDheir\Mapit\Extractors\RouteExtractor;
use AbdullahDheir\Mapit\Routes\RuntimeRouteReader;
use AbdullahDheir\Mapit\Scanner;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Artisan;

const SCAN_MODE_SHOP = __DIR__.'/../Fixtures/apps/shop';

function brokenRouterScanner(): Scanner
{
    $router = Mockery::mock(Router::class);
    $router->shouldReceive('getMiddlewareGroups')
        ->andThrow(new RuntimeException('Cannot read '.realpath(SCAN_MODE_SHOP).'/routes/web.php in /srv/secret/place/Kernel.php'));

    return new Scanner([new RouteExtractor(new RuntimeRouteReader($router, SCAN_MODE_SHOP))]);
}

it('records runtime mode with no fallback reason', function () {
    $metadata = (new Scanner([RouteExtractor::forApplication(app())]))->scan(SCAN_MODE_SHOP)->metadata;

    expect($metadata['scan_mode'])->toBe('runtime')->and($metadata)->not->toHaveKey('fallback_reason');
});

it('records why it fell back, without absolute paths', function () {
    $metadata = brokenRouterScanner()->scan(SCAN_MODE_SHOP)->metadata;

    expect($metadata['scan_mode'])->toBe('static')
        ->and($metadata['fallback_reason'])->toBe('RuntimeException: Cannot read routes/web.php in Kernel.php');
});

it('says when no router was given', function () {
    $metadata = Scanner::staticOnly()->scan(SCAN_MODE_SHOP)->metadata;

    expect($metadata['scan_mode'])->toBe('static')->and($metadata['fallback_reason'])->toContain('No booted application');
});

it('warns from mapit:scan only in static mode', function (bool $broken) {
    $out = sys_get_temp_dir().'/mapit-mode-'.bin2hex(random_bytes(6)).'.json';
    $this->app->setBasePath(SCAN_MODE_SHOP);
    $this->app->bind(Scanner::class, fn ($app) => $broken ? brokenRouterScanner() : new Scanner([RouteExtractor::forApplication($app)]));

    Artisan::call('mapit:scan', ['--output' => $out]);
    $text = Artisan::output();
    @unlink($out);

    $broken
        ? expect($text)->toContain('static mode', 'RuntimeException')
        : expect($text)->not->toContain('static mode');
})->with([true, false]);
