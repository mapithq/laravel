<?php

use AbdullahDheir\Mapit\Scanner;
use AbdullahDheir\Mapit\Support\BrowserOpener;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    $this->out = sys_get_temp_dir().'/mapit-test-'.bin2hex(random_bytes(6));
    $this->app->setBasePath(__DIR__.'/Fixtures/apps/shop');
    $this->app->useStoragePath($this->out.'/storage');
    // The fixture is not the booted application, so its router must not be read.
    $this->app->bind(Scanner::class, fn () => Scanner::staticOnly());
    // Never launch a real browser from the test suite.
    $this->opener = new class extends BrowserOpener
    {
        public array $opened = [];

        public function open(string $path): bool
        {
            $this->opened[] = $path;

            return true;
        }
    };
    $this->app->instance(BrowserOpener::class, $this->opener);
});

afterEach(function () {
    foreach (['/storage/mapit/graph.json', '/storage/mapit/index.html', '/storage/mapit/.gitignore', '/custom.json', '/index.html'] as $file) {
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

it('writes the viewer next to the graph and opens it only with --open', function () {
    expect(Artisan::call('mapit:scan'))->toBe(0)
        ->and(is_file($this->out.'/storage/mapit/index.html'))->toBeTrue()
        ->and($this->opener->opened)->toBe([]);

    expect(Artisan::call('mapit:scan', ['--open' => true]))->toBe(0)
        ->and($this->opener->opened)->toBe([$this->app->storagePath('mapit/index.html')]);
});

it('puts the viewer next to a custom --output and reports it', function () {
    Artisan::call('mapit:scan', ['--json' => true, '--output' => $this->out.'/custom.json']);

    expect(json_decode(Artisan::output(), true)['viewer'])->toBe($this->out.'/index.html')
        ->and(is_file($this->out.'/index.html'))->toBeTrue();
});

it('refuses an --output that the viewer would overwrite', function () {
    expect(Artisan::call('mapit:scan', ['--output' => $this->out.'/index.html']))->toBe(1);
});

it('keeps its default output out of git without overwriting an existing .gitignore', function () {
    $ignore = $this->out.'/storage/mapit/.gitignore';

    Artisan::call('mapit:scan');
    expect(file_get_contents($ignore))->toBe("*\n");

    file_put_contents($ignore, "!graph.json\n");
    Artisan::call('mapit:scan');
    expect(file_get_contents($ignore))->toBe("!graph.json\n");
});

it('adds no .gitignore to a custom --output folder', function () {
    Artisan::call('mapit:scan', ['--output' => $this->out.'/custom.json']);

    expect(is_file($this->out.'/.gitignore'))->toBeFalse();
});

it('explains that --output must be a file when given a folder', function () {
    mkdir($this->out, 0755, true);

    expect(Artisan::call('mapit:scan', ['--output' => $this->out]))->toBe(1)
        ->and(Artisan::output())->toContain('is a directory');
});

it('reports an --output it cannot write to without a stack trace', function () {
    mkdir($this->out, 0755, true);
    file_put_contents($this->out.'/custom.json', '');

    // A file where a folder is needed fails on every platform and for every user.
    expect(Artisan::call('mapit:scan', ['--output' => $this->out.'/custom.json/graph.json']))->toBe(1)
        ->and(Artisan::output())->toContain('Cannot create directory');
});
