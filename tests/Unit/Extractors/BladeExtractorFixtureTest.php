<?php

use AbdullahDheir\Mapit\Extractors\BladeExtractor;
use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const BLADE_FIXTURE = __DIR__.'/../../Fixtures/apps/blade';

function scanBlade(): Graph
{
    $graph = new Graph;
    (new BladeExtractor)->extract(ProjectFiles::for(BLADE_FIXTURE), $graph);

    return $graph;
}

function bladeEdge(string $from, string $type, string $to): Edge
{
    $edge = collect(scanBlade()->edges())->first(fn (Edge $e) => $e->id() === "{$from}|{$type}|{$to}");
    expect($edge)->not->toBeNull("missing edge {$from}|{$type}|{$to}");

    return $edge;
}

it('matches the expected nodes and edges', function () {
    $expected = ExpectedGraph::fromFile(BLADE_FIXTURE.'/EXPECTED.md');
    $graph = scanBlade();
    $report = '';
    foreach (['page', 'ui_element'] as $type) {
        $report .= ExpectedGraph::diff($type, $expected->nodeIds($type), ExpectedGraph::actualNodeIds($graph, $type))
            .$expected->locationReport($graph, $type);
    }
    foreach (['navigates_to', 'submits_to', 'contains', 'includes', 'authorized_by', 'protected_by'] as $type) {
        $report .= ExpectedGraph::diff($type, $expected->edgeIds($type), ExpectedGraph::actualEdgeIds($graph, $type));
    }

    expect($report)->toBe('', "\n".$report);
});

it('labels elements as a reader sees them', function () {
    $graph = scanBlade();

    foreach (ExpectedGraph::fromFile(BLADE_FIXTURE.'/EXPECTED.md')->rows('ui_element') as [$id, $label]) {
        expect($graph->node($id)?->label)->toBe($label, $id);
    }
});

it('records why an element is guarded', function () {
    $delete = bladeEdge('ui_element:posts:button:DELETE:posts.destroy', 'authorized_by', 'policy:App\Policies\PostPolicy');
    $upgrade = bladeEdge('ui_element:posts:link:GET:upgrade', 'authorized_by', 'policy:App\Policies\PostPolicy');
    $register = bladeEdge('ui_element:layouts.main:link:GET:register', 'protected_by', 'middleware:auth');

    expect($delete->confidence)->toBe(Confidence::Inferred)
        ->and($delete->meta)->toMatchArray(['ability' => 'update', 'via' => 'variable-name'])
        ->and($delete->evidence[0]->line)->toBe(7)
        ->and($upgrade->confidence)->toBe(Confidence::Certain)
        ->and($upgrade->meta)->toMatchArray(['ability' => 'create', 'negated' => true])
        ->and($register->meta)->toMatchArray(['guard' => 'admin', 'negated' => true]);
});

it('keeps include context and form evidence', function () {
    $menu = bladeEdge('page:layouts.main', 'includes', 'page:partials.user-menu');
    $save = bladeEdge('ui_element:posts:button:PUT:/posts/1', 'submits_to', 'route:?:PUT:/posts/1');
    $graph = scanBlade();

    expect($menu->meta['directive'])->toBe('include')
        ->and($menu->meta['guards'][0]['directive'])->toBe('auth')
        ->and(array_map(fn ($e) => $e->line, $save->evidence))->toBe([28, 30])
        ->and($graph->node('ui_element:posts:button:PUT:/posts/1')->meta)->toMatchArray(['spoofed' => true, 'section' => 'content'])
        ->and($graph->node('route:?:PUT:/posts/1')->meta)->toMatchArray(['uri' => '/posts/1', 'method' => 'PUT'])
        ->and($graph->node('ui_element:posts:livewire:POST:like')->meta['livewire'])->toBe(['event' => 'click', 'action' => 'like'])
        ->and($graph->node('page:posts')->meta['layout'])->toBe('layouts.main');
});
