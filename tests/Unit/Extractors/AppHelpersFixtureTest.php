<?php

use Mapit\Doctor\Doctor;
use Mapit\Graph\Graph;
use Mapit\Scanner;
use Mapit\Support\ProjectFiles;
use Mapit\Tests\Support\ExpectedGraph;

const APP_HELPERS_FIXTURE = __DIR__.'/../../Fixtures/apps/app-helpers';

function scanAppHelpers(): Graph
{
    static $graph = null;

    return $graph ??= Scanner::staticOnly()->scan(APP_HELPERS_FIXTURE, 'app')->graph;
}

it('emits exactly the expected edges through the app wrappers, with confidence, via and evidence', function (string $type) {
    $expected = array_map(
        fn (array $row): string => implode(' ', $row),
        ExpectedGraph::fromFile(APP_HELPERS_FIXTURE.'/EXPECTED.md')->rows($type),
    );
    $actual = [];
    foreach (scanAppHelpers()->edges() as $edge) {
        if ($edge->type->value === $type) {
            $actual[] = "{$edge->id()} {$edge->confidence->value} ".($edge->meta['via'] ?? '—')." {$edge->evidence[0]->file}:{$edge->evidence[0]->line}";
        }
    }
    sort($expected);
    sort($actual);

    $report = ExpectedGraph::diff($type, $expected, $actual);
    expect($report)->toBe('', "\n".$report);
})->with(['renders', 'navigates_to', 'submits_to']);

it('reads no view from a name that is not one literal, or from a function that is not a wrapper', function () {
    $renders = [];
    foreach (scanAppHelpers()->edges() as $edge) {
        if ($edge->type->value === 'renders') {
            $renders[] = $edge->to;
        }
    }

    expect($renders)->not->toContain('page:panel.orders.decoy')
        ->and(array_filter($renders, fn (string $to): bool => str_contains($to, 'DECOY') || str_ends_with($to, '.')))->toBe([])
        ->and(scanAppHelpers()->node('page:panel.orders.decoy'))->toBeNull();
});

it('leaves a link whose wrapper name is not one literal, or cannot be told, without a target', function () {
    $links = [];
    foreach (scanAppHelpers()->nodes() as $node) {
        if ($node->type->value === 'ui_element' && in_array($node->line, [7, 9, 10], true)) {
            $links[$node->line] = $node;
        }
    }
    $targets = [];
    foreach (scanAppHelpers()->edges() as $edge) {
        $targets[$edge->from][] = $edge->to;
    }

    expect(array_keys($links))->toBe([7, 9, 10]);
    foreach ($links as $line => $node) {
        expect($node->meta['target_kind'])->toBe('dynamic', "line {$line}")
            ->and(array_filter($targets[$node->id] ?? [], fn (string $to): bool => str_starts_with($to, 'route:')))->toBe([], "line {$line}");
    }
});

it('does not call a wrapper link to a missing route a broken link', function () {
    $graph = scanAppHelpers();
    $placeholder = $graph->node('route:?:panel.orders.missing');
    $problems = (new Doctor)->diagnose($graph, [], ProjectFiles::for(APP_HELPERS_FIXTURE));

    expect($placeholder?->meta['unresolved'] ?? null)->toBeTrue()
        ->and($placeholder?->confidence->value)->toBe('inferred')
        ->and(array_filter($problems, fn ($p): bool => $p->code === 'broken_link'))->toBe([]);
});

it('keeps the route parameters a wrapper passes on', function () {
    $node = scanAppHelpers()->node('ui_element:panel.orders.index:link:GET:panel.orders.show');

    expect($node?->meta['params'] ?? null)->toBe('$order')
        ->and($node?->meta['target_kind'] ?? null)->toBe('name');
});

it('has an EXPECTED.md whose file:line references point at real lines', function () {
    preg_match_all('/([\w.\/-]+\.php):(\d+)/', file_get_contents(APP_HELPERS_FIXTURE.'/EXPECTED.md'), $matches, PREG_SET_ORDER);

    expect($matches)->not->toBe([]);
    foreach ($matches as [$ref, $path, $line]) {
        $lines = file(APP_HELPERS_FIXTURE.'/'.$path, FILE_IGNORE_NEW_LINES);
        expect($lines[(int) $line - 1] ?? '')->not->toBe('', "{$ref} is not a line with code");
    }
});

it('says why a wrapper link has no target: the reason is on the element', function () {
    $reasons = [];
    foreach (scanAppHelpers()->nodes() as $node) {
        if ($node->type->value === 'ui_element' && $node->meta['target_kind'] === 'dynamic') {
            $reasons[$node->line] = [$node->meta['target_via'] ?? null, $node->meta['target_reason'] ?? null];
        }
    }

    expect($reasons[7])->toBe(['helper:shopSpacedRoute', 'strip_leaves_space'])
        ->and($reasons[9])->toBe(['helper:shopRoute', 'non_literal_argument'])
        ->and($reasons[10])->toBe([null, null])
        ->and($reasons[15])->toBe(['helper:shopUserRoute', 'prefix_unreadable'])
        ->and($reasons[16])->toBe(['helper:shopRoute', 'no_argument']);

    $resolved = scanAppHelpers()->node('ui_element:panel.orders.index:link:GET:panel.orders.show');
    expect($resolved->meta)->not->toHaveKey('target_via')->not->toHaveKey('target_reason');
});

it('says in the unresolved entry that a wrapper computed the name but no route was read', function () {
    $entries = [];
    foreach (Scanner::staticOnly()->scan(APP_HELPERS_FIXTURE, 'app')->metadata['unresolved'] as $entry) {
        $entries[$entry['id']] = $entry;
    }

    expect($entries['route:?:panel.orders.missing']['target'])->toBe(['by' => 'name', 'value' => 'panel.orders.missing', 'reason' => 'computed_no_route'])
        ->and(scanAppHelpers()->node('route:?:panel.orders.missing')?->meta['reason'] ?? null)->toBe('computed_no_route');
});

it('does not give a reason to an unresolved name that no app wrapper built', function () {
    $metadata = Scanner::staticOnly()->scan(__DIR__.'/../../Fixtures/apps/blade', 'app')->metadata;

    expect($metadata['unresolved'])->not->toBe([]);
    foreach ($metadata['unresolved'] as $entry) {
        expect($entry['target'] ?? [])->not->toHaveKey('reason');
    }
});
