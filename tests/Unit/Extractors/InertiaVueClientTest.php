<?php

use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Scanner;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const INERTIA_VUE_CLIENT_FIXTURE = __DIR__.'/../../Fixtures/apps/inertia-vue';

function scanInertiaVueClient(): Graph
{
    static $graph = null;

    return $graph ??= Scanner::staticOnly()->scan(INERTIA_VUE_CLIENT_FIXTURE)->graph;
}

function inertiaVueClientExpected(): ExpectedGraph
{
    return ExpectedGraph::fromFile(INERTIA_VUE_CLIENT_FIXTURE.'/EXPECTED.md');
}

/** @return array<string, Edge> keyed by `from|type|to` */
function inertiaVueClientEdges(): array
{
    $edges = [];
    foreach (scanInertiaVueClient()->edges() as $edge) {
        $edges["{$edge->from}|{$edge->type->value}|{$edge->to}"] = $edge;
    }

    return $edges;
}

it('finds the links, forms and buttons of every page', function () {
    $report = ExpectedGraph::diff('ui_element', inertiaVueClientExpected()->nodeIds('ui_element'), ExpectedGraph::actualNodeIds(scanInertiaVueClient(), 'ui_element'));
    expect($report)->toBe('', "\n".$report);
});

it('defines each element at its tag and gives it the label a user sees', function () {
    expect(inertiaVueClientExpected()->locationReport(scanInertiaVueClient(), 'ui_element'))->toBe('');

    foreach (inertiaVueClientExpected()->rows('ui_element') as [$id, $label]) {
        expect(scanInertiaVueClient()->node($id)?->label)->toBe($label, $id);
    }
});

it('emits the expected edges', function (string $type) {
    $report = ExpectedGraph::diff($type, inertiaVueClientExpected()->edgeIds($type), ExpectedGraph::actualEdgeIds(scanInertiaVueClient(), $type));
    expect($report)->toBe('', "\n".$report);
})->with(['navigates_to', 'submits_to', 'contains', 'authorized_by', 'includes']);

it('marks as inferred only the edges that come from a pattern or a JavaScript condition', function () {
    $actual = [];
    foreach (inertiaVueClientEdges() as $key => $edge) {
        if (str_starts_with($edge->from, 'ui_element:inertia::') && $edge->confidence === Confidence::Inferred) {
            $actual[] = "{$edge->from}|{$edge->type->value}|{$edge->to}";
        }
    }
    sort($actual);

    $expected = [];
    foreach (inertiaVueClientExpected()->rows('inferred_edges') as [$from, $to]) {
        $type = str_starts_with($to, 'policy:') ? 'authorized_by' : 'navigates_to';
        $expected[] = "{$from}|{$type}|{$to}";
    }
    sort($expected);

    expect($actual)->toBe($expected);
});

it('keeps the partial reloads and the visibility conditions', function () {
    $edges = inertiaVueClientEdges();
    foreach (inertiaVueClientExpected()->rows('only') as [$from, $to, $only]) {
        $edge = $edges["{$from}|".(str_contains($from, ':form:') || str_contains($from, 'POST') ? 'submits_to' : 'navigates_to')."|{$to}"] ?? $edges["{$from}|submits_to|{$to}"];
        expect(implode(', ', $edge->meta['only'] ?? []))->toBe($only, $from);
    }
    foreach (inertiaVueClientExpected()->rows('visible_if') as [$id, $expression]) {
        expect(scanInertiaVueClient()->node($id)->meta['visible_if'] ?? null)->toBe($expression);
    }
});

it('names the scan method on every page it read, and on no other', function () {
    foreach (inertiaVueClientExpected()->rows('page_meta') as [$id, , , $scan]) {
        expect(scanInertiaVueClient()->node($id)->meta['scan'] ?? null)->toBe($scan === '—' ? null : $scan, $id);
    }
});

it('cites both the tag and the call a handler makes', function () {
    $edge = inertiaVueClientEdges()['ui_element:inertia::Home:button:GET:/about|navigates_to|route:GET:/about'];
    $lines = array_map(fn ($e) => "{$e->file}:{$e->line}", $edge->evidence);
    sort($lines);

    expect($lines)->toBe(['resources/js/pages/Home.vue:16', 'resources/js/pages/Home.vue:8']);
});

it('gives an edge to no route for a URL in a variable or for a pattern no route fits', function () {
    $from = fn (string $id): array => array_values(array_filter(array_keys(inertiaVueClientEdges()), fn (string $k) => str_starts_with($k, "{$id}|") && ! str_contains($k, '|contains|')));

    expect($from('ui_element:inertia::Home:link:GET:{next}'))->toBe([])
        ->and($from('ui_element:inertia::Orders/Show:button:DELETE:/orders/{}'))->toBe([])
        ->and($from('ui_element:inertia::Orders/Index:link:GET:/orders/{}'))->toBe([]);
});

it('leaves no unresolved route placeholder behind', function () {
    $result = Scanner::staticOnly()->scan(INERTIA_VUE_CLIENT_FIXTURE);

    expect($result->metadata['unresolved'])->toBe([]);
});

it('tells a layout from a component, and how an include was made', function () {
    foreach (inertiaVueClientExpected()->rows('component_kind') as [$id, $kind]) {
        expect(scanInertiaVueClient()->node($id)?->meta['kind'] ?? null)->toBe($kind, $id);
    }

    $edges = inertiaVueClientEdges();
    foreach (inertiaVueClientExpected()->rows('includes') as [$from, $to, $via]) {
        expect($edges["{$from}|includes|{$to}"]->meta['via'] ?? null)->toBe($via, $from);
    }
});

it('says how a URL was read: Ziggy and Wayfinder names, Wayfinder actions, or an expression', function () {
    foreach (inertiaVueClientExpected()->rows('url_kind') as [$id, $kind]) {
        expect(scanInertiaVueClient()->node($id)?->meta['target_kind'] ?? null)->toBe($kind, $id);
    }
});

it('puts a component link on the component, once, whichever page includes it', function () {
    $owners = [];
    foreach (scanInertiaVueClient()->edges() as $edge) {
        if ($edge->type->value === 'contains' && str_contains($edge->to, 'OrderRow.vue:link')) {
            $owners[] = $edge->from;
        }
    }

    expect($owners)->toBe(['page:inertia::@/Components/OrderRow.vue']);
});
