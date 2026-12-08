<?php

use AbdullahDheir\Mapit\Extractors\ControllerExtractor;
use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

/*
 * Scores ControllerExtractor against the shop ground truth. Only rows that start in a
 * controller action or a service are its job; the others belong to Blade extraction.
 */

const CONTROLLER_SHOP = __DIR__.'/../../Fixtures/apps/shop';

function scanShopControllers(): Graph
{
    $graph = new Graph;
    (new ControllerExtractor)->extract(ProjectFiles::for(CONTROLLER_SHOP), $graph);

    return $graph;
}

/** @return list<list<string>> */
function controllerRows(string $section): array
{
    return ExpectedGraph::fromFile(CONTROLLER_SHOP.'/EXPECTED.md')->rows($section);
}

/** @return list<string> */
function shopEdgeEnds(Graph $graph, string $type): array
{
    $ids = array_map(
        fn (Edge $e): string => $e->id(),
        array_filter($graph->edges(), fn (Edge $e): bool => $e->type->value === $type),
    );
    sort($ids);

    return array_values($ids);
}

it('emits the expected from -> to edges', function (string $type) {
    $expected = [];
    foreach (controllerRows($type) as $row) {
        if (str_starts_with($row[0], 'controller_action:')) {
            $expected[] = "{$row[0]}|{$type}|{$row[1]}";
        }
    }
    sort($expected);

    $report = ExpectedGraph::diff($type, $expected, shopEdgeEnds(scanShopControllers(), $type));
    expect($report)->toBe('', "\n".$report);
})->with(['renders', 'navigates_to', 'validated_by', 'authorized_by']);

it('emits the expected method-level edge ids', function (string $type) {
    // `reads (3) / writes (1)` share one table under the `reads` heading.
    $section = $type === 'writes' ? 'reads' : $type;
    $expected = [];
    foreach (controllerRows($section) as $row) {
        // The job's own dispatches are JobExtractor's.
        if (str_contains($row[0], "|{$type}|") && ! str_starts_with($row[0], 'job:')) {
            $expected[] = $row[0];
        }
    }
    sort($expected);

    expect($expected)->not->toBeEmpty();
    $report = ExpectedGraph::diff($type, $expected, shopEdgeEnds(scanShopControllers(), $type));
    expect($report)->toBe('', "\n".$report);
})->with(['calls', 'reads', 'writes', 'dispatches', 'requests_external']);

it('cites the expected evidence line for every edge', function () {
    $want = [
        'renders' => ['CheckoutController.php:12', 'ProductController.php:14', 'ProductController.php:19'],
        'navigates_to' => ['HomeController.php:11', 'OrderController.php:18'],
        'validated_by' => ['OrderController.php:12'],
        'authorized_by' => ['OrderController.php:14'],
        'calls' => ['OrderController.php:16'],
        'reads' => ['ProductController.php:12', 'ProductController.php:13', 'ProductController.php:18'],
        'writes' => ['OrderService.php:18'],
        'dispatches' => ['OrderService.php:24', 'OrderService.php:31', 'OrderService.php:33'],
        'requests_external' => ['OrderService.php:26'],
    ];
    foreach ($want as $type => $lines) {
        $got = [];
        foreach (scanShopControllers()->edges() as $edge) {
            if ($edge->type->value === $type) {
                $got[] = basename($edge->evidence[0]->file).':'.$edge->evidence[0]->line;
                expect($edge->evidence[0]->extractor)->toBe('ControllerExtractor')
                    ->and($edge->evidence[0]->snippet)->not->toBe('')
                    ->and($edge->confidence)->toBe(Confidence::Certain);
            }
        }
        sort($got);
        expect($got)->toBe($lines, $type);
    }
});

it('records how each edge was found', function () {
    $meta = [];
    foreach (scanShopControllers()->edges() as $edge) {
        $meta[$edge->type->value] = $edge->meta;
    }

    expect($meta['calls'])->toMatchArray(['from_method' => 'store', 'method' => 'create', 'via' => 'method-injection'])
        ->and($meta['validated_by'])->toMatchArray(['via' => 'type-hint'])
        ->and($meta['authorized_by'])->toMatchArray(['ability' => 'create', 'via' => 'convention'])
        ->and($meta['requests_external'])->toMatchArray(['from_method' => 'create', 'http_method' => 'POST', 'url' => 'https://payments.example.com/v1/charges']);
});

it('emits exactly one service and one external api, and nothing from the health closure', function () {
    $graph = scanShopControllers();

    expect(ExpectedGraph::actualNodeIds($graph, 'service'))->toBe(['service:App\Services\OrderService'])
        ->and(ExpectedGraph::actualNodeIds($graph, 'external_api'))->toBe(['external_api:payments.example.com'])
        ->and($graph->node('controller_action:App\Http\Controllers\Controller@authorize'))->toBeNull();
    foreach ($graph->edges() as $edge) {
        expect($edge->from)->not->toContain('closure@')
            ->and($edge->to)->not->toBe('model:App\Models\OrderItem');
    }
});

it('is deterministic', function () {
    $json = fn (): string => json_encode([array_map(fn ($n) => $n->toArray(), scanShopControllers()->nodes()), array_map(fn ($e) => $e->toArray(), scanShopControllers()->edges())]);

    expect($json())->toBe($json());
});
