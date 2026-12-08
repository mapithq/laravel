<?php

use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Scanner;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const BINDINGS_FIXTURE = __DIR__.'/../../Fixtures/apps/bindings';

function scanBindings(): Graph
{
    static $graph = null;

    return $graph ??= Scanner::staticOnly()->scan(BINDINGS_FIXTURE)->graph;
}

it('follows interface calls to their implementations, with confidence and evidence', function () {
    $expected = array_map(
        fn (array $row): string => implode(' ', $row),
        ExpectedGraph::fromFile(BINDINGS_FIXTURE.'/EXPECTED.md')->rows('calls'),
    );
    $actual = [];
    foreach (scanBindings()->edges() as $edge) {
        if ($edge->type->value === 'calls') {
            $actual[] = "{$edge->id()} {$edge->confidence->value} {$edge->evidence[0]->file}:{$edge->evidence[0]->line}";
        }
    }
    sort($expected);
    sort($actual);

    $report = ExpectedGraph::diff('calls', $expected, $actual);
    expect($report)->toBe('', "\n".$report);
});

it('says how each implementation was found', function () {
    $via = [];
    foreach (scanBindings()->edges() as $edge) {
        if ($edge->meta['implementation'] ?? false) {
            $via[substr(strrchr($edge->to, '\\'), 1)] = $edge->meta['via'];
        }
    }

    expect($via['SmtpMailer'])->toBe('binding')
        ->and($via['CsvExporter'])->toBe('contextual-binding')
        ->and($via['PdfExporter'])->toBe('implements');
});

it('analyses the implementation, so its external calls reach the entry point', function () {
    expect(scanBindings()->node('external_api:pay.example.com')?->meta['used_by'] ?? null)
        ->toBe(['controller_action:App\Http\Controllers\OrderController@store']);
});
