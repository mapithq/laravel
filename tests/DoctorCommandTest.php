<?php

use AbdullahDheir\Mapit\Scanner;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    // The fixture is not the booted application, so its router must not be read.
    $this->app->bind(Scanner::class, fn () => Scanner::staticOnly());
});

it('lists the problems and fails when one is high severity', function () {
    $this->app->setBasePath(__DIR__.'/Fixtures/apps/doctor');

    expect(Artisan::call('mapit:doctor'))->toBe(1);

    expect(Artisan::output())->toContain('HIGH', 'broken_link', 'resources/views/home.blade.php:3', 'Fix:', '1 high, 4 medium, 4 low');
});

it('succeeds when nothing is high severity', function () {
    $this->app->setBasePath(__DIR__.'/Fixtures/apps/shop');

    expect(Artisan::call('mapit:doctor'))->toBe(0);
});

it('prints JSON with --json and hides lower severities with --severity', function () {
    $this->app->setBasePath(__DIR__.'/Fixtures/apps/doctor');

    expect(Artisan::call('mapit:doctor', ['--json' => true, '--severity' => 'medium']))->toBe(1);

    $report = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

    expect($report['counts'])->toBe(['high' => 1, 'medium' => 4, 'low' => 4])
        ->and(array_unique(array_column($report['problems'], 'severity')))->toBe(['high', 'medium']);
});

it('rejects an unknown severity', function () {
    $this->app->setBasePath(__DIR__.'/Fixtures/apps/doctor');

    expect(Artisan::call('mapit:doctor', ['--severity' => 'urgent']))->toBe(2);
});
