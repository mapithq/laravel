<?php

use AbdullahDheir\Mapit\Extractors\RouteExtractor;
use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

/*
 * Scores RouteExtractor (static mode) against the shop fixture's ground truth.
 * Failures print a missing/extra diff against EXPECTED.md.
 */

function scanShopRoutes(): Graph
{
    $graph = new Graph;
    (new RouteExtractor)->extract(ProjectFiles::for(__DIR__.'/../../Fixtures/apps/shop'), $graph);

    return $graph;
}

function shopExpected(): ExpectedGraph
{
    return ExpectedGraph::fromFile(__DIR__.'/../../Fixtures/apps/shop/EXPECTED.md');
}

it('emits exactly the expected node ids', function (string $type) {
    $report = ExpectedGraph::diff($type, shopExpected()->nodeIds($type), ExpectedGraph::actualNodeIds(scanShopRoutes(), $type));

    expect($report)->toBe('', "\n".$report);
})->with(['route', 'controller_action', 'middleware']);

it('emits exactly the expected edge ids', function (string $type) {
    $report = ExpectedGraph::diff($type, shopExpected()->edgeIds($type), ExpectedGraph::actualEdgeIds(scanShopRoutes(), $type));

    expect($report)->toBe('', "\n".$report);
})->with(['handled_by', 'protected_by']);

it('defines routes and actions where EXPECTED.md says', function (string $type) {
    $graph = scanShopRoutes();
    $report = '';
    foreach (shopExpected()->rows($type) as $row) {
        $node = $graph->node($row[0]);
        $at = $row[count($row) - 1];
        $got = $node?->file === null ? 'null' : "{$node->file}:{$node->line}";
        if ($got !== $at) {
            $report .= "  {$row[0]}: expected {$at}, got {$got}\n";
        }
    }

    expect($report)->toBe('', "\n".$report);
})->with(['route', 'controller_action']);

it('keeps middleware order and evidence', function () {
    $graph = scanShopRoutes();
    $report = '';
    foreach (shopExpected()->rows('protected_by') as [$from, $to, $position, $evidence]) {
        $edge = collect($graph->edges())->first(fn ($e) => $e->from === $from && $e->to === $to);
        $got = $edge === null ? 'missing' : $edge->evidence[0]->file.':'.$edge->evidence[0]->line;
        if ($edge === null || (string) ($edge->meta['position'] ?? '') !== $position || $got !== $evidence) {
            $report .= "  {$from} -> {$to}: expected position {$position} at {$evidence}, got ".json_encode($edge?->meta)." at {$got}\n";
        }
    }

    expect($report)->toBe('', "\n".$report);
});

it('has no file or line on framework middleware, and every edge is certain', function () {
    $graph = scanShopRoutes();

    foreach ($graph->nodes() as $node) {
        if ($node->type->value === 'middleware') {
            expect($node->file)->toBeNull()->and($node->line)->toBeNull();
        }
        expect($node->confidence)->toBe(Confidence::Certain);
    }
    foreach ($graph->edges() as $edge) {
        expect($edge->confidence)->toBe(Confidence::Certain);
        expect($edge->evidence[0]->extractor)->toBe('RouteExtractor');
    }
});

it('never emits HEAD, /up, or the excluded resource routes', function () {
    $ids = array_map(fn ($n) => $n->id, array_filter(scanShopRoutes()->nodes(), fn ($n) => $n->type->value === 'route'));

    foreach ($ids as $id) {
        expect($id)->not->toContain('HEAD')->not->toBe('route:GET:/up');
    }
    expect($ids)->not->toContain('route:GET:/products/create');
});

it('is deterministic', function () {
    expect(scanShopRoutes()->stats())->toBe(scanShopRoutes()->stats());
});
