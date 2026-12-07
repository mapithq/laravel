<?php

use AbdullahDheir\Mapit\Extractors\ModelExtractor;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

it('matches the shop model layer', function () {
    $root = __DIR__.'/../../Fixtures/apps/shop';
    $expected = ExpectedGraph::fromFile($root.'/EXPECTED.md');
    $graph = new Graph;
    (new ModelExtractor)->extract(ProjectFiles::for($root), $graph);

    $relations = array_values(array_map(
        fn (Edge $e) => $e->id(),
        array_filter($graph->edges(), fn (Edge $e) => $e->type->value === 'relates_to'),
    ));

    $report = ExpectedGraph::diff('model', $expected->nodeIds('model'), ExpectedGraph::actualNodeIds($graph, 'model'))
        .ExpectedGraph::diff('maps_to_table', $expected->edgeIds('maps_to_table'), ExpectedGraph::actualEdgeIds($graph, 'maps_to_table'))
        .ExpectedGraph::diff('relates_to', $expected->nodeIds('relates_to'), $relations)
        .$expected->locationReport($graph, 'model');

    expect($report)->toBe('', "\n".$report);
});
