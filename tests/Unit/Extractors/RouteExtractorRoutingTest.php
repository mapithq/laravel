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
})->with(['route', 'controller_action', 'middleware', 'page']);

it('emits exactly the expected edges', function (string $type) {
    $report = ExpectedGraph::diff($type, routingExpected()->edgeIds($type), ExpectedGraph::actualEdgeIds(scanRouting(), $type));

    expect($report)->toBe('', "\n".$report);
})->with(['handled_by', 'protected_by', 'renders', 'navigates_to']);

it('defines routes, actions and pages where EXPECTED.md says', function (string $type) {
    $report = routingExpected()->locationReport(scanRouting(), $type);

    expect($report)->toBe('', "\n".$report);
})->with(['route', 'controller_action', 'page']);

it('names routes as EXPECTED.md says', function () {
    $graph = scanRouting();
    $report = '';
    foreach (routingExpected()->rows('route') as [$id, $name]) {
        if (str_starts_with($id, 'route:?:')) {
            continue;
        }
        $got = $graph->node($id)?->meta['name'] ?? '—';
        if ($got !== $name) {
            $report .= "  {$id}: expected name {$name}, got {$got}\n";
        }
    }

    expect($report)->toBe('', "\n".$report);
});

it('gives each protected_by edge its position and evidence', function () {
    $graph = scanRouting();
    $report = '';
    foreach (routingExpected()->rows('protected_by') as [$from, $to, $position, $evidence]) {
        $edge = collect($graph->edges())->first(fn ($e) => $e->type->value === 'protected_by' && $e->from === $from && $e->to === $to);
        $got = $edge === null ? 'missing' : $edge->evidence[0]->file.':'.$edge->evidence[0]->line;
        if ($edge === null || (string) $edge->meta['position'] !== $position || $got !== $evidence) {
            $report .= "  {$from} -> {$to}: expected position {$position} at {$evidence}, got ".json_encode($edge?->meta)." at {$got}\n";
        }
    }

    expect($report)->toBe('', "\n".$report);
});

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

it('marks a guessed namespace and an unresolved redirect inferred, everything else certain', function () {
    $graph = scanRouting();
    $inferred = collect($graph->edges())->filter(fn ($e) => $e->confidence === Confidence::Inferred);

    expect($inferred->map->id()->values()->all())->toBe([
        'route:DELETE|GET|OPTIONS|PATCH|POST|PUT:/legacy|navigates_to|route:?:/not-registered',
        'route:GET:/about|handled_by|controller_action:App\Http\Controllers\PageController@about',
    ]);
    expect($graph->node('route:?:/not-registered')->meta['unresolved'])->toBeTrue()
        ->and($graph->node('route:?:/not-registered')->confidence)->toBe(Confidence::Inferred);
});

it('keeps view and redirect details on the route and gives them no controller action', function () {
    $graph = scanRouting();

    expect($graph->node('route:GET:/welcome')->meta['view'])->toBe('welcome')
        ->and($graph->node('route:DELETE|GET|OPTIONS|PATCH|POST|PUT:/old-contact')->meta['redirect'])->toBe('/contact')
        ->and($graph->node('route:DELETE|GET|OPTIONS|PATCH|POST|PUT:/old-contact')->meta['status'])->toBe(301)
        ->and($graph->node('route:DELETE|GET|OPTIONS|PATCH|POST|PUT:/home')->meta['status'])->toBe(302)
        ->and($graph->node('route:DELETE|GET|OPTIONS|PATCH|POST|PUT:/go-away')->meta['redirect'])->toBe('https://example.com/away');
    foreach (['/welcome', '/home', '/go-away'] as $uri) {
        $id = collect($graph->nodes())->first(fn ($n) => $n->type->value === 'route' && str_ends_with($n->id, ":{$uri}"))->id;
        expect(collect($graph->edges())->where('from', $id)->where('type.value', 'handled_by'))->toBeEmpty();
    }
});

it('finds an inherited method in the parent class file', function () {
    $node = scanRouting()->node('controller_action:App\Http\Controllers\ReportController@inherited');

    expect($node->file)->toBe('app/Http/Controllers/BaseController.php')->and($node->line)->toBe(7);
});

it('uses the closure line as its id and skips dynamic URIs', function () {
    $graph = scanRouting();

    expect($graph->node('controller_action:closure@routes/web.php:13')?->label)->toBe('closure');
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
