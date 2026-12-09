<?php

use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Scanner;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const INERTIA_SVELTE_FIXTURE = __DIR__.'/../../Fixtures/apps/inertia-svelte';

function scanInertiaSvelte(): Graph
{
    static $graph = null;

    return $graph ??= Scanner::staticOnly()->scan(INERTIA_SVELTE_FIXTURE)->graph;
}

function inertiaSvelteExpected(): ExpectedGraph
{
    return ExpectedGraph::fromFile(INERTIA_SVELTE_FIXTURE.'/EXPECTED.md');
}

it('finds the page files and the client of each page', function () {
    expect(inertiaSvelteExpected()->locationReport(scanInertiaSvelte(), 'page'))->toBe('');

    foreach (inertiaSvelteExpected()->rows('page_meta') as [$id, $client, $via, $scan]) {
        $meta = scanInertiaSvelte()->node($id)->meta;
        expect([$meta['client'] ?? null, $meta['file_via'] ?? null, $meta['scan'] ?? null])->toBe([$client, $via === '—' ? null : $via, $scan], $id);
    }
});

it('finds the links, forms and buttons of every page', function () {
    $report = ExpectedGraph::diff('ui_element', inertiaSvelteExpected()->nodeIds('ui_element'), ExpectedGraph::actualNodeIds(scanInertiaSvelte(), 'ui_element'));

    expect($report)->toBe('', "\n".$report)
        ->and(inertiaSvelteExpected()->locationReport(scanInertiaSvelte(), 'ui_element'))->toBe('');

    foreach (inertiaSvelteExpected()->rows('ui_element') as [$id, $label]) {
        expect(scanInertiaSvelte()->node($id)?->label)->toBe($label, $id);
    }
});

it('emits the expected edges', function (string $type) {
    $report = ExpectedGraph::diff($type, inertiaSvelteExpected()->edgeIds($type), ExpectedGraph::actualEdgeIds(scanInertiaSvelte(), $type));

    expect($report)->toBe('', "\n".$report);
})->with(['renders', 'navigates_to', 'submits_to', 'contains', 'authorized_by', 'includes']);

it('marks as inferred only the edges that come from a pattern or a JavaScript condition', function () {
    $actual = [];
    foreach (scanInertiaSvelte()->edges() as $edge) {
        if (str_starts_with($edge->from, 'ui_element:inertia::') && $edge->confidence === Confidence::Inferred) {
            $actual[] = "{$edge->from}|{$edge->to}";
        }
    }
    sort($actual);

    $expected = array_map(fn (array $row): string => "{$row[0]}|{$row[1]}", inertiaSvelteExpected()->rows('inferred_edges'));
    sort($expected);

    expect($actual)->toBe($expected);
});

it('keeps the partial reloads and the conditions', function () {
    foreach (inertiaSvelteExpected()->rows('only') as [$from, $to, $only]) {
        $edge = collect(scanInertiaSvelte()->edges())->first(fn ($e) => $e->from === $from && $e->to === $to);
        expect(implode(', ', $edge->meta['only'] ?? []))->toBe($only, $from);
    }
    foreach (inertiaSvelteExpected()->rows('visible_if') as [$id, $expression]) {
        expect(scanInertiaSvelte()->node($id)->meta['visible_if'] ?? null)->toBe($expression);
    }
});

it('cites the tag and the call a handler makes', function () {
    $edge = collect(scanInertiaSvelte()->edges())->first(fn ($e) => $e->from === 'ui_element:inertia::Home:button:GET:/orders' && $e->to === 'route:GET:/orders');
    $lines = array_map(fn ($e) => "{$e->file}:{$e->line}", $edge->evidence);
    sort($lines);

    expect($lines)->toBe(['resources/js/Pages/Home.svelte:14', 'resources/js/Pages/Home.svelte:7']);
});

it('gives no edge to a URL in a variable, and leaves nothing unresolved', function () {
    $from = array_filter(scanInertiaSvelte()->edges(), fn ($e) => $e->from === 'ui_element:inertia::Home:link:GET:{next}' && $e->type->value !== 'contains');

    expect($from)->toBe([])
        ->and(Scanner::staticOnly()->scan(INERTIA_SVELTE_FIXTURE)->metadata['unresolved'])->toBe([]);
});

it('does not make an element of an absolute link', function () {
    $ids = ExpectedGraph::actualNodeIds(scanInertiaSvelte(), 'ui_element');

    expect(array_filter($ids, fn (string $id) => str_contains($id, 'example.com')))->toBe([]);
});

it('tells a layout from a component, how an include was made, and how a URL was read', function () {
    foreach (inertiaSvelteExpected()->rows('component_kind') as [$id, $kind]) {
        expect(scanInertiaSvelte()->node($id)?->meta['kind'] ?? null)->toBe($kind, $id);
    }
    $edges = collect(scanInertiaSvelte()->edges());
    foreach (inertiaSvelteExpected()->rows('includes') as [$from, $to, $via]) {
        expect($edges->first(fn ($e) => $e->from === $from && $e->to === $to)?->meta['via'] ?? null)->toBe($via, $from);
    }
    foreach (inertiaSvelteExpected()->rows('url_kind') as [$id, $kind]) {
        expect(scanInertiaSvelte()->node($id)?->meta['target_kind'] ?? null)->toBe($kind, $id);
    }
});
