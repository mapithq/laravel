<?php

use AbdullahDheir\Mapit\Scanner;
use AbdullahDheir\Mapit\Tests\Support\AccuracyReport;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const E2E_SHOP = __DIR__.'/../Fixtures/apps/shop';

const ACCURACY_DOC = __DIR__.'/../../docs/accuracy.md';

function shopAccuracy(): AccuracyReport
{
    return AccuracyReport::compare(
        ExpectedGraph::fromFile(E2E_SHOP.'/EXPECTED.md'),
        Scanner::staticOnly()->scan(E2E_SHOP)->graph,
    );
}

it('reads every expected edge and node from EXPECTED.md', function () {
    $report = shopAccuracy();

    // The totals EXPECTED.md states; a parsing slip would silently inflate the scores.
    expect(array_sum(array_map(fn (array $g): int => count($g['expected']), $report->edges)))->toBe(65)
        ->and(array_sum(array_map(fn (array $g): int => count($g['expected']), $report->nodes)))->toBe(48);
});

it('emits no edge or node the ground truth does not have', function () {
    $report = shopAccuracy();

    foreach ([...$report->edges, ...$report->nodes] as ['expected' => $expected, 'actual' => $actual]) {
        expect(array_values(array_diff($actual, $expected)))->toBe([]);
    }
});

it('keeps docs/accuracy.md current', function () {
    $markdown = shopAccuracy()->toMarkdown();
    fwrite(STDOUT, "\n".$markdown);

    if (getenv('MAPIT_UPDATE_ACCURACY')) {
        file_put_contents(ACCURACY_DOC, $markdown);
    }

    $currentMarkdown = is_file(ACCURACY_DOC) ? file_get_contents(ACCURACY_DOC) : '';

    expect(str_replace(["\r\n", "\r"], "\n", $currentMarkdown))->toBe(
        $markdown,
        'Accuracy changed: run MAPIT_UPDATE_ACCURACY=1 vendor/bin/pest tests/EndToEnd and review the diff.',
    );
});
