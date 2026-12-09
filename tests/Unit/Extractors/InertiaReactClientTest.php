<?php

use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Scanner;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const INERTIA_REACT_FIXTURE = __DIR__.'/../../Fixtures/apps/inertia-react';

function scanInertiaReact(): Graph
{
    static $graph = null;

    return $graph ??= Scanner::staticOnly()->scan(INERTIA_REACT_FIXTURE)->graph;
}

function inertiaReactExpected(): ExpectedGraph
{
    return ExpectedGraph::fromFile(INERTIA_REACT_FIXTURE.'/EXPECTED.md');
}

it('finds the page files and the client of each page', function () {
    expect(inertiaReactExpected()->locationReport(scanInertiaReact(), 'page'))->toBe('');

    foreach (inertiaReactExpected()->rows('page_meta') as [$id, $client, $via, $scan]) {
        $meta = scanInertiaReact()->node($id)->meta;
        expect([$meta['client'] ?? null, $meta['file_via'] ?? null, $meta['scan'] ?? null])->toBe([$client, $via === '—' ? null : $via, $scan], $id);
    }
});

it('finds the links, forms and buttons of every page', function () {
    $report = ExpectedGraph::diff('ui_element', inertiaReactExpected()->nodeIds('ui_element'), ExpectedGraph::actualNodeIds(scanInertiaReact(), 'ui_element'));

    expect($report)->toBe('', "\n".$report)
        ->and(inertiaReactExpected()->locationReport(scanInertiaReact(), 'ui_element'))->toBe('');

    foreach (inertiaReactExpected()->rows('ui_element') as [$id, $label]) {
        expect(scanInertiaReact()->node($id)?->label)->toBe($label, $id);
    }
});

it('emits the expected edges', function (string $type) {
    $report = ExpectedGraph::diff($type, inertiaReactExpected()->edgeIds($type), ExpectedGraph::actualEdgeIds(scanInertiaReact(), $type));

    expect($report)->toBe('', "\n".$report);
})->with(['renders', 'navigates_to', 'submits_to', 'contains', 'authorized_by', 'includes']);

it('marks as inferred only the edges that come from a pattern or a JavaScript condition', function () {
    $actual = [];
    foreach (scanInertiaReact()->edges() as $edge) {
        if (str_starts_with($edge->from, 'ui_element:inertia::') && $edge->confidence === Confidence::Inferred) {
            $actual[] = "{$edge->from}|{$edge->to}";
        }
    }
    sort($actual);

    $expected = array_map(fn (array $row): string => "{$row[0]}|{$row[1]}", inertiaReactExpected()->rows('inferred_edges'));
    sort($expected);

    expect($actual)->toBe($expected);
});

it('keeps the partial reloads and the conditions', function () {
    foreach (inertiaReactExpected()->rows('only') as [$from, $to, $only]) {
        $edge = collect(scanInertiaReact()->edges())->first(fn ($e) => $e->from === $from && $e->to === $to);
        expect(implode(', ', $edge->meta['only'] ?? []))->toBe($only, $from);
    }
    foreach (inertiaReactExpected()->rows('visible_if') as [$id, $expression]) {
        expect(scanInertiaReact()->node($id)->meta['visible_if'] ?? null)->toBe($expression);
    }
});

it('cites the tag and the call a handler makes', function () {
    $edge = collect(scanInertiaReact()->edges())->first(fn ($e) => $e->from === 'ui_element:inertia::Home:button:GET:/orders' && $e->to === 'route:GET:/orders');
    $lines = array_map(fn ($e) => "{$e->file}:{$e->line}", $edge->evidence);
    sort($lines);

    expect($lines)->toBe(['resources/js/Pages/Home.tsx:15', 'resources/js/Pages/Home.tsx:7']);
});

it('gives no edge to a URL in a variable, and leaves nothing unresolved', function () {
    $from = array_filter(scanInertiaReact()->edges(), fn ($e) => $e->from === 'ui_element:inertia::Home:link:GET:{next}' && $e->type->value !== 'contains');

    expect($from)->toBe([])
        ->and(Scanner::staticOnly()->scan(INERTIA_REACT_FIXTURE)->metadata['unresolved'])->toBe([]);
});

it('does not make an element of an absolute link', function () {
    $ids = ExpectedGraph::actualNodeIds(scanInertiaReact(), 'ui_element');

    expect(array_filter($ids, fn (string $id) => str_contains($id, 'example.com')))->toBe([]);
});

it('tells a layout from a component, how an include was made, and how a URL was read', function () {
    foreach (inertiaReactExpected()->rows('component_kind') as [$id, $kind]) {
        expect(scanInertiaReact()->node($id)?->meta['kind'] ?? null)->toBe($kind, $id);
    }
    $edges = collect(scanInertiaReact()->edges());
    foreach (inertiaReactExpected()->rows('includes') as [$from, $to, $via]) {
        expect($edges->first(fn ($e) => $e->from === $from && $e->to === $to)?->meta['via'] ?? null)->toBe($via, $from);
    }
    foreach (inertiaReactExpected()->rows('url_kind') as [$id, $kind]) {
        expect(scanInertiaReact()->node($id)?->meta['target_kind'] ?? null)->toBe($kind, $id);
    }
});
