<?php

use AbdullahDheir\Mapit\Extractors\PolicyExtractor;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const POLICIES_FIXTURE = __DIR__.'/../../Fixtures/apps/policies';

function scanPolicies(): Graph
{
    $graph = new Graph;
    (new PolicyExtractor)->extract(ProjectFiles::for(POLICIES_FIXTURE), $graph);

    return $graph;
}

it('matches the expected policies and the models they govern', function () {
    $expected = ExpectedGraph::fromFile(POLICIES_FIXTURE.'/EXPECTED.md');
    $graph = scanPolicies();
    $report = ExpectedGraph::diff('policy', $expected->nodeIds('policy'), ExpectedGraph::actualNodeIds($graph, 'policy'))
        .ExpectedGraph::diff('governs', $expected->edgeIds('governs'), ExpectedGraph::actualEdgeIds($graph, 'governs'))
        .$expected->locationReport($graph, 'policy');

    expect($report)->toBe('', "\n".$report);
});

it('lists the abilities, inherited ones included, and notes a before() bypass', function () {
    $meta = scanPolicies()->node('policy:App\Policies\PostPolicy')->meta;

    expect(array_column($meta['abilities'], 'name'))->toBe(['update', 'viewAny'])
        ->and($meta['abilities'][1])->toBe(['name' => 'viewAny', 'file' => 'app/Policies/BasePolicy.php', 'line' => 12])
        ->and($meta['before'])->toBeTrue();
});

it('says how each model was found', function () {
    $via = [];
    foreach (scanPolicies()->edges() as $edge) {
        $via[$edge->to] = [$edge->meta['via'], $edge->evidence[0]->file];
    }

    expect($via['model:App\Models\Invoice'])->toBe(['registered', 'app/Providers/AuthServiceProvider.php'])
        ->and($via['model:App\Models\Post'])->toBe(['convention', 'app/Policies/PostPolicy.php']);
});
