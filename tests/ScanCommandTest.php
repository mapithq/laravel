<?php

use AbdullahDheir\Mapit\Scanner;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    $this->out = sys_get_temp_dir().'/mapit-test-'.bin2hex(random_bytes(6));
    $this->app->setBasePath(__DIR__.'/Fixtures/apps/shop');
    $this->app->useStoragePath($this->out.'/storage');
    // The fixture is not the booted application, so its router must not be read.
    $this->app->bind(Scanner::class, fn () => Scanner::staticOnly());
});

afterEach(function () {
    foreach (['/storage/mapit/graph.json', '/custom.json'] as $file) {
        @unlink($this->out.$file);
    }
    foreach (['/storage/mapit', '/storage', ''] as $dir) {
        @rmdir($this->out.$dir);
    }
});

it('writes the graph to storage/mapit and prints a summary', function () {
    expect(Artisan::call('mapit:scan'))->toBe(0);

    $output = Artisan::output();
    expect($output)->toContain('Node type', 'handled_by', 'Certain', 'Inferred', 'Scanned');

    $graph = json_decode(file_get_contents($this->out.'/storage/mapit/graph.json'), true);
    expect($graph['schema_version'])->toBe(1)
        ->and($graph['metadata']['unresolved'])->toBe([])
        ->and($graph['edges'])->not->toBeEmpty();
});

it('prints only JSON stats with --json and honours --output', function () {
    expect(Artisan::call('mapit:scan', ['--json' => true, '--output' => $this->out.'/custom.json']))->toBe(0);

    $stats = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

    expect($stats['output'])->toBe($this->out.'/custom.json')
        ->and($stats['certain_edges'] + $stats['inferred_edges'])->toBe($stats['edges'])
        ->and(is_file($this->out.'/custom.json'))->toBeTrue();
});
