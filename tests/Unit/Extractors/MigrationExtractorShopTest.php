<?php

use Mapit\Extractors\MigrationExtractor;
use Mapit\Graph\Edge;
use Mapit\Graph\Graph;
use Mapit\Support\ProjectFiles;
use Mapit\Tests\Support\ExpectedGraph;

it('matches the shop table layer', function () {
    $root = __DIR__.'/../../Fixtures/apps/shop';
    $expected = ExpectedGraph::fromFile($root.'/EXPECTED.md');
    $graph = new Graph;
    (new MigrationExtractor)->extract(ProjectFiles::for($root), $graph);

    $report = ExpectedGraph::diff('table', $expected->nodeIds('table'), ExpectedGraph::actualNodeIds($graph, 'table'))
        .ExpectedGraph::diff('references', $expected->nodeIds('references'), array_map(fn (Edge $e) => $e->id(), $graph->edges()));

    // The table rows carry columns and foreign keys after the location.
    foreach ($expected->rows('table') as [$id, $at, $columns]) {
        $names = array_map(fn (string $c) => explode(' ', $c)[0], explode(', ', $columns));
        expect(array_column($graph->node($id)->meta['columns'], 'name'))->toBe($names, $id)
            ->and("{$graph->node($id)->file}:{$graph->node($id)->line}")->toBe($at, $id);
    }

    expect($report)->toBe('', "\n".$report);
});
