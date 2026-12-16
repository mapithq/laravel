<?php

use PhpParser\ParserFactory;

/*
 * Guards the `ui-legacy` fixture and its ground truth (EXPECTED.md) against rot.
 * It does not check that EXPECTED.md is *correct*, only that it still points at
 * real code: every `path:line` reference must name an existing, non-blank line.
 */

const UI_LEGACY_FIXTURE = __DIR__.'/../../Fixtures/apps/ui-legacy';

it('contains only PHP that parses', function () {
    $parser = (new ParserFactory)->createForNewestSupportedVersion();
    $files = new RegexIterator(
        new RecursiveIteratorIterator(new RecursiveDirectoryIterator(UI_LEGACY_FIXTURE, FilesystemIterator::SKIP_DOTS)),
        '/(?<!\.blade)\.php$/',
    );

    $count = 0;
    foreach ($files as $file) {
        expect($parser->parse(file_get_contents($file->getPathname())))
            ->toBeArray("{$file->getPathname()} did not parse");
        $count++;
    }

    expect($count)->toBeGreaterThan(0);
});

it('has an EXPECTED.md whose file:line references point at real lines', function () {
    $expected = file_get_contents(UI_LEGACY_FIXTURE.'/EXPECTED.md');

    preg_match_all('/([\w.\/-]+\.(?:php|json)):(\d+)/', $expected, $matches, PREG_SET_ORDER);
    expect($matches)->not->toBeEmpty();

    foreach ($matches as [$ref, $path, $line]) {
        $file = UI_LEGACY_FIXTURE.'/'.$path;
        expect(is_file($file))->toBeTrue("EXPECTED.md references missing file {$path}");

        $lines = file($file, FILE_IGNORE_NEW_LINES);
        expect(trim($lines[(int) $line - 1] ?? ''))
            ->not->toBe('', "EXPECTED.md reference {$ref} points at a blank or missing line");
    }
});

it('lists every view in EXPECTED.md as a page, and no other', function () {
    $expected = file_get_contents(UI_LEGACY_FIXTURE.'/EXPECTED.md');
    preg_match('/^### `page`\R(.*?)^##/ms', $expected, $section);
    // A `livewire::` page is a component class, not a view file.
    preg_match_all('/^\| `page:(?!livewire::)([^`]+)` \|/m', $section[1], $m);

    $views = [];
    $root = UI_LEGACY_FIXTURE.'/resources/views';
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
        $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($root) + 1));
        $views[] = str_replace('/', '.', substr($relative, 0, -strlen('.blade.php')));
    }

    sort($views);
    $listed = $m[1];
    sort($listed);

    expect($listed)->toBe($views);
});
