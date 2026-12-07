<?php

use AbdullahDheir\Mapit\Extractors\FormRequestExtractor;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const REQUESTS_FIXTURE = __DIR__.'/../../Fixtures/apps/requests';

function scanRequests(): Graph
{
    $graph = new Graph;
    (new FormRequestExtractor)->extract(ProjectFiles::for(REQUESTS_FIXTURE), $graph);

    return $graph;
}

function requestNode(string $name): ?Node
{
    return scanRequests()->node("form_request:App\\Http\\Requests\\{$name}");
}

it('defines each concrete form request at its class declaration, with no edges', function () {
    $expected = ExpectedGraph::fromFile(REQUESTS_FIXTURE.'/EXPECTED.md');
    $graph = scanRequests();

    $report = ExpectedGraph::diff('form_request', $expected->nodeIds('form_request'), ExpectedGraph::actualNodeIds($graph, 'form_request'))
        .$expected->locationReport($graph, 'form_request');
    expect($report)->toBe('', "\n".$report)
        ->and($graph->edges())->toBe([]);
});

it('reads string, array, Rule::, object and closure rules', function () {
    $meta = requestNode('StoreOrderRequest')->meta;

    expect($meta['fields'])->toBe(['email', 'status', 'reference', 'coupon', 'note', 'total'])
        ->and($meta['rules'])->toBe([
            'email' => ['required', 'email', 'max:255'],
            'status' => ['required', 'Rule::in([pending,paid])'],
            'reference' => ['required', 'Rule::unique(orders,reference)', 'new App\Rules\Uppercase'],
            'coupon' => ['nullable', 'Rule::exists(coupons,code)->where(active,true)'],
            'note' => ['nullable', 'closure'],
            'total' => ['required', 'numeric', '?'],
        ])
        ->and($meta)->not->toHaveKey('rules_partial');
});

it('keeps what is literal and flags the rest as partial', function (string $class, array $rules) {
    $meta = requestNode($class)->meta;

    expect($meta['rules'])->toBe($rules)
        ->and($meta['rules_partial'])->toBeTrue();
})->with([
    'array_merge' => ['ArchiveOrderRequest', ['reason' => ['required', 'string']]],
    'non-literal key' => ['PingRequest', ['message' => ['string']]],
]);

it('records what authorize() does', function (string $class, array $authorize) {
    expect(requestNode($class)->meta['authorize'])->toEqual($authorize);
})->with([
    'can()' => ['StoreOrderRequest', ['result' => 'policy', 'ability' => 'create', 'subject' => 'App\Models\Order']],
    'Gate' => ['UpdateOrderRequest', ['result' => 'policy', 'ability' => 'update', 'subject' => 'route:order']],
    'false' => ['ArchiveOrderRequest', ['result' => 'false']],
    'inherited true' => ['SearchOrderRequest', ['result' => 'true']],
    'not declared' => ['PingRequest', ['result' => 'default']],
]);

it('gives evidence for the class and both methods', function () {
    $lines = array_map(fn ($e) => "{$e->file}:{$e->line}", requestNode('StoreOrderRequest')->evidence);

    expect($lines)->toEqualCanonicalizing([
        'app/Http/Requests/StoreOrderRequest.php:10',
        'app/Http/Requests/StoreOrderRequest.php:12',
        'app/Http/Requests/StoreOrderRequest.php:17',
    ]);
});

it('has an EXPECTED.md whose file:line references point at real lines', function () {
    preg_match_all('/([\w.\/-]+\.php):(\d+)/', file_get_contents(REQUESTS_FIXTURE.'/EXPECTED.md'), $matches, PREG_SET_ORDER);

    foreach ($matches as [$ref, $path, $line]) {
        $lines = file(REQUESTS_FIXTURE.'/'.$path, FILE_IGNORE_NEW_LINES);
        expect(trim($lines[(int) $line - 1] ?? ''))->not->toBe('', "{$ref} points at a blank line");
    }
});
