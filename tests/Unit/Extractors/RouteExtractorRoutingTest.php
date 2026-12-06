<?php

use AbdullahDheir\Mapit\Extractors\RouteExtractor;
use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

/* Static mode against the `routing` fixture: the patterns `shop` does not use. */

function scanRouting(): Graph
{
    $graph = new Graph;
    (new RouteExtractor)->extract(ProjectFiles::for(__DIR__.'/../../Fixtures/apps/routing'), $graph);

    return $graph;
}

function routingExpected(): ExpectedGraph
{
    return ExpectedGraph::fromFile(__DIR__.'/../../Fixtures/apps/routing/EXPECTED.md');
}

it('emits exactly the expected nodes', function (string $type) {
    $report = ExpectedGraph::diff($type, routingExpected()->nodeIds($type), ExpectedGraph::actualNodeIds(scanRouting(), $type));

    expect($report)->toBe('', "\n".$report);
})->with(['route', 'controller_action', 'middleware']);

it('emits exactly the expected edges', function (string $type) {
    $report = ExpectedGraph::diff($type, routingExpected()->edgeIds($type), ExpectedGraph::actualEdgeIds(scanRouting(), $type));

    expect($report)->toBe('', "\n".$report);
})->with(['handled_by', 'protected_by']);

it('puts middleware in order with parameters', function () {
    $edges = collect(scanRouting()->edges())->where('type.value', 'protected_by')->where('from', 'route:GET:/reports')->sortBy('meta.position')->values();

    expect($edges->map(fn ($e) => [$e->to, $e->meta['position'], $e->meta['parameters']])->all())->toBe([
        ['middleware:group:web', 0, []],
        ['middleware:auth', 1, []],
        ['middleware:throttle', 2, ['60', '1']],
    ]);
});

it('only names a route when the route itself is named', function () {
    $graph = scanRouting();

    expect($graph->node('route:GET:/admin/inherited')->meta)->not->toHaveKey('name')
        ->and($graph->node('route:GET:/admin/nested/deep')->meta['name'])->toBe('admin.nested.deep')
        ->and($graph->node('route:GET|POST:/contact')->meta['name'])->toBe('contact');
});

it('marks a guessed controller namespace inferred and everything else certain', function () {
    $inferred = collect(scanRouting()->edges())->filter(fn ($e) => $e->confidence === Confidence::Inferred);

    expect($inferred->map->id()->values()->all())->toBe([
        'route:GET:/about|handled_by|controller_action:App\Http\Controllers\PageController@about',
    ]);
});

it('finds an inherited method in the parent class file', function () {
    $node = scanRouting()->node('controller_action:App\Http\Controllers\ReportController@inherited');

    expect($node->file)->toBe('app/Http/Controllers/BaseController.php')->and($node->line)->toBe(7);
});

it('uses the closure line as its id and skips dynamic URIs', function () {
    $graph = scanRouting();

    expect($graph->node('controller_action:closure@routes/web.php:10')?->label)->toBe('closure');
    foreach ($graph->nodes() as $node) {
        expect($node->id)->not->toContain('dynamic');
    }
});

it('falls back to routes/web.php and routes/api.php without bootstrap/app.php, as inferred groups', function () {
    $tmp = sys_get_temp_dir().'/mapit-routes-'.uniqid();
    mkdir($tmp.'/routes', 0777, true);
    file_put_contents($tmp.'/routes/web.php', "<?php\nRoute::get('/a', fn () => 1);\n");
    file_put_contents($tmp.'/routes/api.php', "<?php\nRoute::get('/b', fn () => 1);\n");

    $graph = new Graph;
    (new RouteExtractor)->extract(ProjectFiles::for($tmp), $graph);
    $ids = array_map(fn ($n) => $n->id, $graph->nodes());

    expect($ids)->toContain('route:GET:/a', 'route:GET:/api/b', 'middleware:group:web', 'middleware:group:api')
        ->and($graph->stats()['inferred_edges'])->toBe(2);

    array_map('unlink', glob($tmp.'/routes/*'));
    rmdir($tmp.'/routes');
    rmdir($tmp);
});

it('survives a route file with a syntax error', function () {
    $tmp = sys_get_temp_dir().'/mapit-routes-'.uniqid();
    mkdir($tmp.'/routes', 0777, true);
    file_put_contents($tmp.'/routes/web.php', "<?php\nRoute::get('/ok', fn () => 1);\nRoute::get('/broken', ;\n");

    $graph = new Graph;
    (new RouteExtractor)->extract(ProjectFiles::for($tmp), $graph);

    expect($graph->node('route:GET:/ok'))->not->toBeNull();

    unlink($tmp.'/routes/web.php');
    rmdir($tmp.'/routes');
    rmdir($tmp);
});
