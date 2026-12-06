<?php

use PhpParser\ParserFactory;

/*
 * Guards the `shop` fixture and its ground truth (EXPECTED.md) against rot.
 * It does not check that EXPECTED.md is *correct*, only that it still points at
 * real code: every `path:line` reference must name an existing, non-blank line.
 */

const SHOP_FIXTURE = __DIR__.'/../../Fixtures/apps/shop';

it('contains only PHP that parses', function () {
    $parser = (new ParserFactory)->createForNewestSupportedVersion();
    $files = new RegexIterator(
        new RecursiveIteratorIterator(new RecursiveDirectoryIterator(SHOP_FIXTURE, FilesystemIterator::SKIP_DOTS)),
        '/(?<!\.blade)\.php$/',
    );

    $count = 0;
    foreach ($files as $file) {
        expect($parser->parse(file_get_contents($file->getPathname())))
            ->toBeArray("{$file->getPathname()} did not parse");
        $count++;
    }

    expect($count)->toBeGreaterThan(20);
});

it('has an EXPECTED.md whose file:line references point at real lines', function () {
    $expected = file_get_contents(SHOP_FIXTURE.'/EXPECTED.md');

    preg_match_all('/([\w.\/-]+\.(?:php|json)):(\d+)/', $expected, $matches, PREG_SET_ORDER);
    expect($matches)->not->toBeEmpty();

    foreach ($matches as [$ref, $path, $line]) {
        $file = SHOP_FIXTURE.'/'.$path;
        expect(is_file($file))->toBeTrue("EXPECTED.md references missing file {$path}");

        $lines = file($file, FILE_IGNORE_NEW_LINES);
        expect(trim($lines[(int) $line - 1] ?? ''))
            ->not->toBe('', "EXPECTED.md reference {$ref} points at a blank or missing line");
    }
});
