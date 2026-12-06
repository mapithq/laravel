<?php

use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\NodeType;

it('merges nodes added twice by id', function () {
    $g = new Graph;
    $g->addNode(makeNode('model:App\\Order', NodeType::Model, meta: ['table' => 'orders'], evidence: [ev('app/Models/Order.php', 9)]));
    $g->addNode(makeNode('model:App\\Order', NodeType::Model, null, null, meta: ['x' => 1], evidence: [ev('app/S.php', 17, 'ServiceExtractor')]));

    $nodes = $g->nodes();

    expect($nodes)->toHaveCount(1)
        ->and($nodes[0]->evidence)->toHaveCount(2)
        ->and($nodes[0]->meta)->toEqual(['table' => 'orders', 'x' => 1])
        ->and($nodes[0]->file)->toBe('app/A.php');
});

it('matches class ids case-insensitively and keeps the declared casing', function () {
    $g = new Graph;
    $g->addNode(makeNode('model:app\\models\\order', NodeType::Model, null, null, evidence: [ev('s.php', 1, 'ServiceExtractor')]));
    $g->addNode(makeNode('model:App\\Models\\Order', NodeType::Model));

    expect($g->nodes())->toHaveCount(1)
        ->and($g->nodes()[0]->id)->toBe('model:App\\Models\\Order')
        ->and($g->node('model:APP\\MODELS\\ORDER'))->not->toBeNull();
});

it('does not fold case for ids that are not class names', function () {
    $g = new Graph;
    $g->addNode(makeNode('route:GET:/Users', NodeType::Route));
    $g->addNode(makeNode('route:GET:/users', NodeType::Route));

    expect($g->nodes())->toHaveCount(2);
});

it('dedupes edges by id and merges their evidence', function () {
    $g = new Graph;
    $g->addEdge(makeEdge('route:POST:/o', 'controller_action:App\\C@s', EdgeType::HandledBy, evidence: [ev('routes/web.php', 14, 'RouteExtractor')]));
    $g->addEdge(makeEdge('route:POST:/o', 'controller_action:App\\C@s', EdgeType::HandledBy, evidence: [ev('routes/web.php', 15, 'RouteExtractor')], confidence: Confidence::Inferred));

    $edges = $g->edges();

    expect($edges)->toHaveCount(1)
        ->and($edges[0]->evidence)->toHaveCount(2)
        ->and($edges[0]->confidence)->toBe(Confidence::Certain);
});

it('keeps calls through different methods as separate edges', function () {
    $g = new Graph;
    $g->addEdge(makeEdge('service:App\\S', 'model:App\\O', EdgeType::Writes, ['from_method' => 'create', 'method' => 'create']));
    $g->addEdge(makeEdge('service:App\\S', 'model:App\\O', EdgeType::Writes, ['from_method' => 'cancel', 'method' => 'update']));

    expect($g->edges())->toHaveCount(2);
});

it('rewrites edge endpoints to the declared id casing', function () {
    $g = new Graph;
    $g->addNode(makeNode('service:App\\Services\\OrderService', NodeType::Service));
    $g->addEdge(makeEdge('controller_action:App\\C@s', 'service:app\\services\\orderservice', EdgeType::Calls));

    expect($g->edges()[0]->to)->toBe('service:App\\Services\\OrderService');
});

it('collapses edges that become identical after casing is resolved', function () {
    $g = new Graph;
    $g->addEdge(makeEdge('controller_action:App\\C@s', 'service:app\\s', EdgeType::Calls, evidence: [ev('a.php', 1)]));
    $g->addEdge(makeEdge('controller_action:App\\C@s', 'service:App\\S', EdgeType::Calls, evidence: [ev('a.php', 2)]));

    expect($g->edges())->toHaveCount(1)->and($g->edges()[0]->evidence)->toHaveCount(2);
});

it('returns nodes and edges sorted by id regardless of insertion order', function () {
    $nodes = [
        makeNode('table:b', NodeType::Table),
        makeNode('model:App\\M', NodeType::Model),
        makeNode('page:a', NodeType::Page),
    ];
    $edges = [
        makeEdge('page:a', 'page:b', EdgeType::Includes),
        makeEdge('model:App\\M', 'table:b', EdgeType::MapsToTable),
    ];

    $one = new Graph;
    $two = new Graph;
    foreach ($nodes as $n) {
        $one->addNode($n);
    }
    foreach (array_reverse($nodes) as $n) {
        $two->addNode($n);
    }
    foreach ($edges as $e) {
        $one->addEdge($e);
    }
    foreach (array_reverse($edges) as $e) {
        $two->addEdge($e);
    }

    expect(array_map(fn ($n) => $n->id, $one->nodes()))->toBe(['model:App\\M', 'page:a', 'table:b'])
        ->and($one->nodes())->toEqual($two->nodes())
        ->and($one->edges())->toEqual($two->edges());
});

it('computes stats', function () {
    $g = new Graph;
    $g->addNode(makeNode('page:a', NodeType::Page));
    $g->addNode(makeNode('page:b', NodeType::Page));
    $g->addNode(makeNode('table:t', NodeType::Table));
    $g->addEdge(makeEdge('page:a', 'page:b', EdgeType::Includes));
    $g->addEdge(makeEdge('page:b', 'page:a', EdgeType::Includes, confidence: Confidence::Inferred));

    expect($g->stats())->toBe([
        'edges' => 2,
        'edges_by_type' => ['includes' => 2],
        'inferred_edges' => 1,
        'nodes' => 3,
        'nodes_by_type' => ['page' => 2, 'table' => 1],
    ]);
});

it('rebuilds itself from the json shape', function () {
    $g = new Graph;
    $g->addNode(makeNode('page:a', NodeType::Page));
    $g->addNode(makeNode('page:b', NodeType::Page));
    $g->addEdge(makeEdge('page:a', 'page:b', EdgeType::Includes, ['directive' => 'extends']));

    $copy = Graph::fromArray(json_decode(json_encode([
        'nodes' => array_map(fn ($n) => $n->toArray(), $g->nodes()),
        'edges' => array_map(fn ($e) => $e->toArray(), $g->edges()),
        'schema_version' => 1,
    ]), true));

    expect($copy->nodes())->toEqual($g->nodes())->and($copy->edges())->toEqual($g->edges());
});

it('rejects a schema version it does not know', function () {
    Graph::fromArray(['schema_version' => 2, 'nodes' => [], 'edges' => []]);
})->throws(InvalidArgumentException::class);
