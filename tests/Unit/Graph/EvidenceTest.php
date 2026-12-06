<?php

use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Evidence;

it('collapses whitespace and trims the snippet to one line', function () {
    $e = new Evidence('a.php', 3, 'RouteExtractor', "  Route::get(\n\t'/x'  )  ");

    expect($e->snippet)->toBe("Route::get( '/x' )");
});

it('caps the snippet at 120 characters', function () {
    $e = new Evidence('a.php', 3, 'RouteExtractor', str_repeat('a', 300));

    expect(mb_strlen($e->snippet))->toBe(120);
});

it('rejects a line below 1', function () {
    new Evidence('a.php', 0, 'RouteExtractor', 'x');
})->throws(InvalidArgumentException::class);

it('builds a key from file, line and extractor', function () {
    expect(ev('a.php', 4, 'RouteExtractor')->key())->toBe('a.php|4|RouteExtractor');
});

it('sorts by file, then line, then extractor', function () {
    $list = [
        ev('b.php', 1, 'A'),
        ev('a.php', 10, 'A'),
        ev('a.php', 2, 'Z'),
        ev('a.php', 2, 'B'),
    ];

    usort($list, Evidence::compare(...));

    expect(array_map(fn ($e) => $e->key(), $list))->toBe([
        'a.php|2|B', 'a.php|2|Z', 'a.php|10|A', 'b.php|1|A',
    ]);
});

it('round-trips through an array', function () {
    $e = new Evidence('a.php', 4, 'RouteExtractor', 'Route::get()');

    expect(Evidence::fromArray($e->toArray()))->toEqual($e)
        ->and($e->toArray())->toBe([
            'extractor' => 'RouteExtractor',
            'file' => 'a.php',
            'line' => 4,
            'snippet' => 'Route::get()',
        ]);
});

it('picks the strongest confidence', function () {
    expect(Confidence::strongest(Confidence::Inferred, Confidence::Certain))->toBe(Confidence::Certain)
        ->and(Confidence::strongest(Confidence::Inferred, Confidence::Inferred))->toBe(Confidence::Inferred);
});
