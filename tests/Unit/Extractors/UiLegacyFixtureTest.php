<?php

use Mapit\Graph\Confidence;
use Mapit\Graph\Graph;
use Mapit\Scanner;
use Mapit\Tests\Support\ExpectedGraph;

const UI_LEGACY_APP = __DIR__.'/../../Fixtures/apps/ui-legacy';

function scanUiLegacy(): Graph
{
    static $graph;

    return $graph ??= Scanner::staticOnly()->scan(UI_LEGACY_APP)->graph;
}

it('has exactly the elements of EXPECTED.md, with their labels and lines', function () {
    $expected = ExpectedGraph::fromFile(UI_LEGACY_APP.'/EXPECTED.md');
    $graph = scanUiLegacy();

    $report = ExpectedGraph::diff('ui_element', $expected->nodeIds('ui_element'), ExpectedGraph::actualNodeIds($graph, 'ui_element'))
        .$expected->locationReport($graph, 'ui_element');

    expect($report)->toBe('', "\n".$report);
    foreach ($expected->rows('ui_element') as [$id, $label]) {
        expect($graph->node($id)?->label)->toBe($label, $id)
            ->and($graph->node($id)?->confidence)->toBe(Confidence::Certain, $id);
    }
});

it('says what a script button opens and which data it carries', function () {
    $rows = ExpectedGraph::fromFile(UI_LEGACY_APP.'/EXPECTED.md')->rows('script');
    $graph = scanUiLegacy();

    foreach ($rows as [$id, $opens, $data]) {
        $meta = $graph->node($id)?->meta ?? [];
        expect($meta['handler'] ?? null)->toBe('script', $id)
            ->and($meta['opens'] ?? null)->toBe($opens === '—' ? null : $opens, $id)
            ->and($meta['data'] ?? [])->toBe($data === '—' ? [] : explode(',', $data), $id);
    }

    $scripted = array_filter($graph->nodes(), static fn ($n): bool => ($n->meta['handler'] ?? null) === 'script');
    expect($scripted)->toHaveCount(count($rows));
});

it('never sends a script button to a route', function () {
    $sent = array_filter(scanUiLegacy()->edges(), static fn ($e): bool => str_contains($e->from, ':button:JS:')
        && in_array($e->type->value, ['navigates_to', 'submits_to'], true));

    expect($sent)->toBe([]);
});

it('submits every form button, the one outside its form included, to the approve route', function () {
    $from = [];
    foreach (scanUiLegacy()->edges() as $edge) {
        if ($edge->type->value === 'submits_to' && $edge->to === 'route:POST:/orders/{order}/approve') {
            $from[] = $edge->from;
        }
    }

    expect($from)->toHaveCount(18)->toContain('ui_element:orders.actions:form:POST:orders.approve');
});
