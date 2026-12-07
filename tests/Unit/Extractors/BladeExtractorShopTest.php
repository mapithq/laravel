<?php

use AbdullahDheir\Mapit\Extractors\BladeExtractor;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

it('reads the shop views', function () {
    $root = __DIR__.'/../../Fixtures/apps/shop';
    $graph = new Graph;
    (new BladeExtractor)->extract(ProjectFiles::for($root), $graph);
    $expected = ExpectedGraph::fromFile($root.'/EXPECTED.md');

    $report = '';
    foreach (['page', 'ui_element'] as $type) {
        $report .= ExpectedGraph::diff($type, $expected->nodeIds($type), ExpectedGraph::actualNodeIds($graph, $type));
    }
    $submit = collect($graph->edges())->first(fn (Edge $e) => $e->type->value === 'submits_to');
    $can = collect($graph->edges())->first(fn (Edge $e) => $e->type->value === 'authorized_by');

    expect($report)->toBe('', "\n".$report)
        ->and($submit->to)->toBe('route:?:orders.store')
        ->and(array_map(fn ($e) => $e->line, $submit->evidence))->toBe([8, 14])
        ->and($can->evidence[0]->line)->toBe(13)
        ->and($can->meta)->toMatchArray(['ability' => 'create', 'via' => 'convention'])
        ->and($graph->node('ui_element:products.index:link:GET:products.show')->label)->toBe('{{ $product->name }}');
});
