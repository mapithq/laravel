<?php

use AbdullahDheir\Mapit\Scanner;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const CLASS_ACTIONS_FIXTURE = __DIR__.'/../../Fixtures/apps/class-actions';

it('links class-only routes to a component page or an invokable action', function () {
    $graph = Scanner::staticOnly()->scan(CLASS_ACTIONS_FIXTURE)->graph;
    $expected = ExpectedGraph::fromFile(CLASS_ACTIONS_FIXTURE.'/EXPECTED.md');

    $report = '';
    foreach (['page', 'controller_action'] as $type) {
        $report .= ExpectedGraph::diff($type, $expected->nodeIds($type), ExpectedGraph::actualNodeIds($graph, $type));
        $report .= $expected->locationReport($graph, $type);
    }
    foreach (['renders', 'handled_by'] as $type) {
        $report .= ExpectedGraph::diff($type, $expected->edgeIds($type), ExpectedGraph::actualEdgeIds($graph, $type));
    }

    expect($report)->toBe('', "\n".$report);

    $page = $graph->node('page:livewire::App\Livewire\Dashboard');
    expect($page->label)->toBe('Dashboard')
        ->and($page->meta)->toBe(['livewire' => true, 'class' => 'App\Livewire\Dashboard']);
});
