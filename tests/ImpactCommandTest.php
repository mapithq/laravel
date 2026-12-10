<?php

use AbdullahDheir\Mapit\Scanner;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    // The fixture is not the booted application, so its router must not be read.
    $this->app->bind(Scanner::class, fn () => Scanner::staticOnly());
    $this->app->setBasePath(__DIR__.'/Fixtures/apps/shop');
});

it('prints the affected pages and routes with their chains', function () {
    expect(Artisan::call('mapit:impact', ['target' => 'orders.store']))->toBe(0);

    expect(Artisan::output())->toContain('Impact of', 'POST /shop/orders', 'Page ', 'resources/views/');
});

it('prints JSON with --json', function () {
    expect(Artisan::call('mapit:impact', ['target' => 'App\Models\Product', '--json' => true]))->toBe(0);

    $report = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

    expect($report)->toHaveKeys(['target', 'counts', 'pages', 'routes', 'background'])
        ->and($report['target'])->toBe(['model:App\Models\Product'])
        ->and($report['counts']['routes'])->toBeGreaterThan(0);
});

it('fails on a target it cannot find', function () {
    expect(Artisan::call('mapit:impact', ['target' => 'NoSuchThing']))->toBe(2);

    expect(Artisan::output())->toContain('Nothing in the graph matches');
});
