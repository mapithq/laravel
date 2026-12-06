<?php

use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;

it('requires the id prefix to match the type', function () {
    makeNode('route:GET:/x', NodeType::Model);
})->throws(InvalidArgumentException::class);

it('requires file and line to be null together', function () {
    makeNode('model:App\\A', NodeType::Model, file: 'a.php', line: null);
})->throws(InvalidArgumentException::class);

it('requires at least one piece of evidence', function () {
    makeNode('model:App\\A', NodeType::Model, evidence: []);
})->throws(InvalidArgumentException::class);

it('lets the defining node win file, line and label over a pure reference', function () {
    $ref = makeNode('model:App\\Order', NodeType::Model, null, null, 'order',
        evidence: [ev('app/Services/S.php', 17, 'ServiceExtractor')]);
    $def = makeNode('model:App\\Order', NodeType::Model, 'app/Models/Order.php', 9, 'Order',
        evidence: [ev('app/Models/Order.php', 9, 'ModelExtractor')]);

    foreach ([$ref->mergeWith($def), $def->mergeWith($ref)] as $merged) {
        expect($merged->file)->toBe('app/Models/Order.php')
            ->and($merged->line)->toBe(9)
            ->and($merged->label)->toBe('Order')
            ->and($merged->evidence)->toHaveCount(2);
    }
});

it('breaks a definition tie by extractor precedence', function () {
    $route = makeNode('route:GET:/x', NodeType::Route, 'routes/web.php', 3, 'GET /x',
        evidence: [ev('routes/web.php', 3, 'RouteExtractor')]);
    $blade = makeNode('route:GET:/x', NodeType::Route, 'resources/views/a.blade.php', 8, 'link',
        evidence: [ev('resources/views/a.blade.php', 8, 'BladeExtractor')]);

    expect($blade->mergeWith($route)->file)->toBe('routes/web.php')
        ->and($route->mergeWith($blade)->file)->toBe('routes/web.php');
});

it('breaks other ties alphabetically', function () {
    $a = makeNode('job:App\\J', NodeType::Job, 'a.php', 1, 'A', evidence: [ev('a.php', 1, 'AlphaExtractor')]);
    $z = makeNode('job:App\\J', NodeType::Job, 'z.php', 1, 'Z', evidence: [ev('z.php', 1, 'ZetaExtractor')]);

    expect($z->mergeWith($a)->file)->toBe('a.php');
});

it('keeps the declared casing of the defining node id', function () {
    $ref = makeNode('model:app\\models\\order', NodeType::Model, null, null);
    $def = makeNode('model:App\\Models\\Order', NodeType::Model);

    expect($ref->mergeWith($def)->id)->toBe('model:App\\Models\\Order');
});

it('deep merges meta with the winner taking scalar conflicts', function () {
    $def = makeNode('model:App\\A', NodeType::Model, meta: ['table' => 'a', 'nested' => ['x' => 1, 'y' => 2]]);
    $ref = makeNode('model:App\\A', NodeType::Model, null, null,
        meta: ['table' => 'b', 'nested' => ['y' => 9, 'z' => 3], 'extra' => true],
        evidence: [ev('b.php', 1, 'ServiceExtractor')]);

    expect($def->mergeWith($ref)->meta)->toEqual([
        'table' => 'a',
        'nested' => ['x' => 1, 'y' => 2, 'z' => 3],
        'extra' => true,
    ]);
});

it('treats lists in meta as scalars', function () {
    $def = makeNode('route:GET:/x', NodeType::Route, meta: ['middleware' => ['auth', 'verified']]);
    $ref = makeNode('route:GET:/x', NodeType::Route, null, null, meta: ['middleware' => ['web']],
        evidence: [ev('b.php', 1, 'BladeExtractor')]);

    expect($def->mergeWith($ref)->meta['middleware'])->toBe(['auth', 'verified']);
});

it('unions evidence, dedupes on file+line+extractor, and sorts', function () {
    $a = makeNode('model:App\\A', NodeType::Model, evidence: [ev('b.php', 1, 'ModelExtractor'), ev('a.php', 5, 'ModelExtractor')]);
    $b = makeNode('model:App\\A', NodeType::Model, evidence: [ev('b.php', 1, 'ModelExtractor', 'other snippet'), ev('a.php', 2, 'ServiceExtractor')]);

    $keys = array_map(fn ($e) => $e->key(), $a->mergeWith($b)->evidence);

    expect($keys)->toBe(['a.php|2|ServiceExtractor', 'a.php|5|ModelExtractor', 'b.php|1|ModelExtractor']);
});

it('lets certain beat inferred', function () {
    $i = makeNode('model:App\\A', NodeType::Model, confidence: Confidence::Inferred);
    $c = makeNode('model:App\\A', NodeType::Model, confidence: Confidence::Certain);

    expect($i->mergeWith($c)->confidence)->toBe(Confidence::Certain)
        ->and($c->mergeWith($i)->confidence)->toBe(Confidence::Certain);
});

it('does not mutate either input when merging', function () {
    $a = makeNode('model:App\\A', NodeType::Model, meta: ['k' => 1]);
    $b = makeNode('model:App\\A', NodeType::Model, null, null, meta: ['k' => 2], evidence: [ev('z.php', 1, 'X')]);
    $beforeA = $a->toArray();
    $beforeB = $b->toArray();

    $a->mergeWith($b);

    expect($a->toArray())->toBe($beforeA)->and($b->toArray())->toBe($beforeB);
});

it('refuses to merge nodes with different ids', function () {
    makeNode('model:App\\A', NodeType::Model)->mergeWith(makeNode('model:App\\B', NodeType::Model));
})->throws(InvalidArgumentException::class);

it('round-trips through an array', function () {
    $n = makeNode('model:App\\A', NodeType::Model, meta: ['table' => 'a']);

    expect(Node::fromArray($n->toArray()))->toEqual($n)
        ->and(array_keys($n->toArray()))->toBe(['confidence', 'evidence', 'file', 'id', 'label', 'line', 'meta', 'type']);
});
