<?php

use AbdullahDheir\Mapit\Inertia\PropReader;
use AbdullahDheir\Mapit\Support\PhpParserFactory;
use PhpParser\Node\Stmt\Return_;

/** The props argument of `return <expr>;` in a file that imports `Inertia\Inertia`. */
function inertiaProps(string $expr): array
{
    $stmts = PhpParserFactory::parse("<?php use Inertia\\Inertia; return {$expr};")->stmts;
    $return = array_values(array_filter($stmts, fn ($s) => $s instanceof Return_))[0];

    return PropReader::read($return->expr);
}

it('keeps the literal keys of a props array, sorted', function () {
    expect(inertiaProps("['b' => 1, 'a' => fn () => 2]"))->toBe(['props' => ['a', 'b'], 'flags' => [], 'complete' => true]);
});

it('records how Inertia loads a prop, including chained calls', function () {
    $read = inertiaProps("[
        'a' => Inertia::defer(fn () => 1),
        'b' => Inertia::optional(fn () => 1),
        'c' => Inertia::lazy(fn () => 1),
        'd' => Inertia::always(1),
        'e' => Inertia::merge([]),
        'f' => Inertia::defer(fn () => 1, 'group')->deepMerge(),
        'g' => Inertia::scroll([]),
        'h' => collect()->merge([]),
    ]");

    expect($read['flags'])->toBe([
        'a' => ['deferred'], 'b' => ['optional'], 'c' => ['lazy'], 'd' => ['always'],
        'e' => ['merge'], 'f' => ['deferred', 'deep_merge'], 'g' => ['scroll'],
    ])->and($read['complete'])->toBeTrue();
});

it('calls a list incomplete when a key is not a literal, or a value is spread in', function (string $expr) {
    expect(inertiaProps($expr)['complete'])->toBeFalse();
})->with([
    'variable key' => ["[\$key => 1, 'a' => 1]"],
    'spread' => ["[...\$more, 'a' => 1]"],
    'list item' => ["['a', 'b']"],
    'variable' => ['$props'],
    'call' => ['array_merge($a, $b)'],
]);

it('has no props and is complete when the call passes none', function () {
    expect(PropReader::read(null))->toBe(['props' => [], 'flags' => [], 'complete' => true]);
});

it('reads the props of a booted Route::inertia() by their keys', function () {
    expect(PropReader::fromArray(['b' => 1, 'a' => 2]))->toBe(['props' => ['a', 'b'], 'flags' => [], 'complete' => true])
        ->and(PropReader::fromArray(['a' => 1, 5 => 2])['complete'])->toBeFalse();
});

it('puts only what is known in the edge meta', function () {
    expect(PropReader::meta('inertia()', PropReader::read(null)))->toBe(['via' => 'inertia()', 'props_complete' => true])
        ->and(PropReader::meta('Inertia::render', inertiaProps("['a' => 1]"), complete: false))
        ->toBe(['via' => 'Inertia::render', 'props' => ['a'], 'props_complete' => false]);
});
