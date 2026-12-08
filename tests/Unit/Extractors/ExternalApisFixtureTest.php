<?php

use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Scanner;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const EXTERNALS_FIXTURE = __DIR__.'/../../Fixtures/apps/externals';

function scanExternals(): Graph
{
    static $graph = null;

    return $graph ??= Scanner::staticOnly()->scan(EXTERNALS_FIXTURE)->graph;
}

it('emits exactly the expected external calls', function () {
    $expected = array_map(
        fn (array $row): string => implode(' ', $row),
        ExpectedGraph::fromFile(EXTERNALS_FIXTURE.'/EXPECTED.md')->rows('requests_external'),
    );
    $actual = [];
    foreach (scanExternals()->edges() as $edge) {
        if ($edge->type->value === 'requests_external') {
            $actual[] = "{$edge->id()} {$edge->confidence->value} {$edge->evidence[0]->file}:{$edge->evidence[0]->line}";
        }
    }
    sort($expected);
    sort($actual);

    $report = ExpectedGraph::diff('requests_external', $expected, $actual);
    expect($report)->toBe('', "\n".$report);
});

it('groups calls into one node per service, with the entry points that use it', function () {
    $expected = [];
    foreach (ExpectedGraph::fromFile(EXTERNALS_FIXTURE.'/EXPECTED.md')->rows('external_api') as [$id, $users]) {
        $expected[$id] = explode(', ', $users);
    }
    $actual = [];
    foreach (scanExternals()->nodes() as $node) {
        if ($node->type->value === 'external_api') {
            $actual[$node->id] = array_map(
                fn (string $user): string => substr(strrchr('\\'.substr(strstr($user, ':'), 1), '\\'), 1),
                $node->meta['used_by'] ?? [],
            );
        }
    }
    ksort($expected);
    ksort($actual);

    expect($actual)->toEqualCanonicalizing($expected)
        ->and(array_keys($actual))->toBe(array_keys($expected));
});

it('names config keys and literal hosts, and keeps every call site as evidence', function () {
    $crm = scanExternals()->node('external_api:service:crm');

    expect($crm->meta['config_keys'])->toBe(['services.crm.token', 'services.crm.url'])
        ->and($crm->meta['host'])->toBe('api.crm.example.com')
        ->and($crm->meta['call_sites'])->toBe(2)
        ->and(scanExternals()->node('external_api:service:geo')->meta)->not->toHaveKey('host')
        ->and(scanExternals()->node('external_api:service:stripe')->label)->toBe('Stripe')
        ->and(scanExternals()->node('external_api:service:stripe')->meta['call_sites'])->toBe(3);
});

it('never puts an env() value in the graph', function () {
    $graph = scanExternals();
    $dump = json_encode([
        array_map(fn ($n) => $n->toArray(), $graph->nodes()),
        array_map(fn ($e) => $e->toArray(), $graph->edges()),
    ]);

    expect($dump)->not->toContain('leak_me_not')->not->toContain('leak-me-not');
});
