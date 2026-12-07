<?php

use AbdullahDheir\Mapit\Extractors\ControllerExtractor;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const CONTROLLERS_FIXTURE = __DIR__.'/../../Fixtures/apps/controllers';

function scanControllers(): Graph
{
    $graph = new Graph;
    (new ControllerExtractor)->extract(ProjectFiles::for(CONTROLLERS_FIXTURE), $graph);

    return $graph;
}

it('emits exactly the expected edges, with confidence and evidence', function (string $type) {
    $expected = array_map(
        fn (array $row): string => implode(' ', $row),
        ExpectedGraph::fromFile(CONTROLLERS_FIXTURE.'/EXPECTED.md')->rows($type),
    );
    $actual = [];
    foreach (scanControllers()->edges() as $edge) {
        if ($edge->type->value === $type) {
            $actual[] = "{$edge->id()} {$edge->confidence->value} {$edge->evidence[0]->file}:{$edge->evidence[0]->line}";
        }
    }
    sort($expected);
    sort($actual);

    $report = ExpectedGraph::diff($type, $expected, $actual);
    expect($report)->toBe('', "\n".$report);
})->with(['validated_by', 'reads', 'writes', 'calls', 'renders', 'navigates_to', 'authorized_by', 'dispatches', 'requests_external']);

it('defines each service at its class declaration', function () {
    $expected = ExpectedGraph::fromFile(CONTROLLERS_FIXTURE.'/EXPECTED.md');
    $graph = scanControllers();

    $report = ExpectedGraph::diff('service', $expected->nodeIds('service'), ExpectedGraph::actualNodeIds($graph, 'service'))
        .$expected->locationReport($graph, 'service');
    expect($report)->toBe('', "\n".$report);
});

it('marks an unknown route name as an unresolved placeholder', function () {
    $node = scanControllers()->node('route:?:posts.missing');

    expect($node?->meta['unresolved'] ?? null)->toBeTrue()
        ->and($node?->confidence->value)->toBe('inferred');
});

it('marks interface dependencies', function () {
    expect(scanControllers()->node('service:App\Services\Gateway')?->meta['interface'] ?? null)->toBeTrue();
});

it('has an EXPECTED.md whose file:line references point at real lines', function () {
    preg_match_all('/([\w.\/-]+\.php):(\d+)/', file_get_contents(CONTROLLERS_FIXTURE.'/EXPECTED.md'), $matches, PREG_SET_ORDER);

    foreach ($matches as [$ref, $path, $line]) {
        $lines = file(CONTROLLERS_FIXTURE.'/'.$path, FILE_IGNORE_NEW_LINES);
        expect(trim($lines[(int) $line - 1] ?? ''))->not->toBe('', "{$ref} points at a blank line");
    }
});
