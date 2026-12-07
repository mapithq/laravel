<?php

use AbdullahDheir\Mapit\Extractors\BladeExtractor;
use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Scanner;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const COMPONENTS_FIXTURE = __DIR__.'/../../Fixtures/apps/components';

function scanComponents(): Graph
{
    $graph = new Graph;
    (new BladeExtractor)->extract(ProjectFiles::for(COMPONENTS_FIXTURE), $graph);

    return $graph;
}

it('links class components to what render() returns', function () {
    $expected = ExpectedGraph::fromFile(COMPONENTS_FIXTURE.'/EXPECTED.md');
    $graph = scanComponents();
    $report = '';
    foreach (['page', 'ui_element'] as $type) {
        $report .= ExpectedGraph::diff($type, $expected->nodeIds($type), ExpectedGraph::actualNodeIds($graph, $type))
            .$expected->locationReport($graph, $type);
    }
    $report .= ExpectedGraph::diff('includes', $expected->edgeIds('includes'), ExpectedGraph::actualEdgeIds($graph, 'includes'));

    expect($report)->toBe('', "\n".$report);
});

it('cites the tag and the render() line, and doubts conditional views', function () {
    $edges = collect(scanComponents()->edges())->keyBy(fn (Edge $e) => $e->id());
    $layout = $edges['page:home|includes|page:layouts.app'];

    expect($layout->meta['component'])->toBe('App\View\Components\AppLayout')
        ->and(array_map(fn ($e) => "{$e->file}:{$e->line}", $layout->evidence))
        ->toBe(['resources/views/home.blade.php:1', 'app/View/Components/AppLayout.php:12'])
        ->and($layout->confidence)->toBe(Confidence::Certain)
        ->and($edges['page:home|includes|page:widgets.full']->confidence)->toBe(Confidence::Inferred);
});

it('leaves nothing unresolved after a full scan', function () {
    $unresolved = array_filter(
        Scanner::staticOnly()->scan(COMPONENTS_FIXTURE)->metadata['unresolved'] ?? [],
        fn ($u) => str_starts_with(((array) $u)['id'], 'page:'),
    );

    expect($unresolved)->toBe([]);
});
