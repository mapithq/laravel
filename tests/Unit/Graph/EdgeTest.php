<?php

use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\EdgeType;

it('builds a plain edge id', function () {
    $e = makeEdge('route:POST:/orders', 'controller_action:App\\C@store', EdgeType::HandledBy);

    expect($e->id())->toBe('route:POST:/orders|handled_by|controller_action:App\\C@store');
});

it('appends the method pair to the id', function () {
    $both = makeEdge('controller_action:App\\C@store', 'service:App\\S', EdgeType::Calls, ['from_method' => 'store', 'method' => 'create']);
    $fromOnly = makeEdge('service:App\\S', 'event:App\\E', EdgeType::Dispatches, ['from_method' => 'create']);
    $toOnly = makeEdge('listener:App\\L', 'event:App\\E', EdgeType::Listens, ['method' => 'handle']);

    expect($both->id())->toEndWith('#store>create')
        ->and($fromOnly->id())->toEndWith('#create>')
        ->and($toOnly->id())->toEndWith('#>handle');
});

it('rejects an edge that is not in the catalogue', function () {
    makeEdge('model:App\\A', 'route:GET:/x', EdgeType::Contains);
})->throws(InvalidArgumentException::class);

it('accepts every endpoint pair of the catalogue', function () {
    $edge = makeEdge('page:a', 'ui_element:a:link:GET:x', EdgeType::Contains);
    $multi = makeEdge('job:App\\J', 'table:orders', EdgeType::Writes);

    expect($edge->type)->toBe(EdgeType::Contains)->and($multi->type)->toBe(EdgeType::Writes);
});

it('requires at least one piece of evidence', function () {
    makeEdge('page:a', 'ui_element:a:link:GET:x', EdgeType::Contains, evidence: []);
})->throws(InvalidArgumentException::class);

it('merges evidence, confidence and meta of the same edge', function () {
    $a = makeEdge('page:a', 'ui_element:a:link:GET:x', EdgeType::Contains, ['k' => 1], Confidence::Inferred, [ev('a.php', 2, 'BladeExtractor')]);
    $b = makeEdge('page:a', 'ui_element:a:link:GET:x', EdgeType::Contains, ['j' => 2], Confidence::Certain, [ev('a.php', 1, 'BladeExtractor')]);

    $m = $a->mergeWith($b);

    expect($m->confidence)->toBe(Confidence::Certain)
        ->and($m->meta)->toEqual(['k' => 1, 'j' => 2])
        ->and(array_map(fn ($e) => $e->line, $m->evidence))->toBe([1, 2]);
});

it('refuses to merge edges with different ids', function () {
    makeEdge('page:a', 'ui_element:a:link:GET:x', EdgeType::Contains)
        ->mergeWith(makeEdge('page:b', 'ui_element:a:link:GET:x', EdgeType::Contains));
})->throws(InvalidArgumentException::class);

it('can be re-pointed at other endpoints without mutating the original', function () {
    $e = makeEdge('ui_element:a:link:GET:x', 'route:?:orders.store', EdgeType::NavigatesTo);
    $r = $e->withEndpoints('ui_element:a:link:GET:x', 'route:POST:/orders');

    expect($r->to)->toBe('route:POST:/orders')->and($e->to)->toBe('route:?:orders.store');
});

it('round-trips through an array', function () {
    $e = makeEdge('page:a', 'page:b', EdgeType::Includes, ['directive' => 'extends']);
    $arr = $e->toArray();

    expect(Edge::fromArray($arr))->toEqual($e)
        ->and($arr['id'])->toBe($e->id())
        ->and(array_keys($arr))->toBe(['confidence', 'evidence', 'from', 'id', 'meta', 'to', 'type']);
});

it('lets a route navigate to another route (Route::redirect) but not a page', function () {
    expect(makeEdge('route:GET:/old', 'route:GET:/new', EdgeType::NavigatesTo)->from)->toBe('route:GET:/old');

    makeEdge('route:GET:/old', 'page:welcome', EdgeType::NavigatesTo);
})->throws(InvalidArgumentException::class);
