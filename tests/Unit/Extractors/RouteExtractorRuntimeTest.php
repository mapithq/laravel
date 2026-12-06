<?php

use AbdullahDheir\Mapit\Extractors\RouteExtractor;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Routes\RuntimeRouteReader;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\Runtime\RuntimeController;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;

/*
 * Runtime mode: the booted Router is the source of truth. The scanned "app" here is
 * an empty folder, so definition lines come from Reflection (no static match).
 */

beforeEach(function () {
    $this->root = sys_get_temp_dir().'/mapit-runtime-'.uniqid();
    mkdir($this->root);
    $this->graph = new Graph;
});

afterEach(function () {
    @rmdir($this->root);
});

function runtimeScan(string $root): Graph
{
    $graph = new Graph;
    $extractor = new RouteExtractor(new RuntimeRouteReader(app()->make('router'), dirname(__DIR__, 3)));
    $extractor->extract(ProjectFiles::for($root), $graph);

    return $graph;
}

it('reads routes, middleware and actions from the booted router', function () {
    Route::middleware('web')->group(function () {
        Route::get('/rt/index', [RuntimeController::class, 'index'])->name('rt.index')->middleware('throttle:10,1');
        Route::get('/rt/invoke', RuntimeController::class);
        Route::get('/rt/closure', fn () => 'x');
    });

    $graph = runtimeScan($this->root);

    expect($graph->node('route:GET:/rt/index'))->not->toBeNull()
        ->and($graph->node('route:GET:/rt/index')->meta['name'])->toBe('rt.index')
        ->and($graph->node('controller_action:'.RuntimeController::class.'@__invoke'))->not->toBeNull();

    $index = $graph->node('controller_action:'.RuntimeController::class.'@index');
    expect($index->file)->toEndWith('tests/Support/Runtime/RuntimeController.php')->and($index->line)->toBe(7);

    $protected = collect($graph->edges())->where('type.value', 'protected_by')->where('from', 'route:GET:/rt/index')->sortBy('meta.position')->values();
    expect($protected->pluck('to')->all())->toBe(['middleware:group:web', 'middleware:throttle'])
        ->and($protected[1]->meta['parameters'])->toBe(['10', '1']);

    $closure = collect($graph->nodes())->first(fn ($n) => str_starts_with($n->id, 'controller_action:closure@'));
    expect($closure->file)->toEndWith('RouteExtractorRuntimeTest.php');
});

it('skips routes that come from packages or the framework', function () {
    Route::get('/rt/own', [RuntimeController::class, 'index']);

    $ids = array_map(fn ($n) => $n->id, runtimeScan($this->root)->nodes());

    expect($ids)->toContain('route:GET:/rt/own')->and($ids)->not->toContain('route:GET:/up');
    foreach ($ids as $id) {
        expect($id)->not->toContain('Illuminate\\');
    }
});

it('falls back to the static result when the router cannot be read', function () {
    mkdir($this->root.'/routes');
    file_put_contents($this->root.'/routes/web.php', "<?php\nRoute::get('/static-only', fn () => 1);\n");

    $router = Mockery::mock(Router::class);
    $router->shouldReceive('getMiddlewareGroups')->andThrow(new RuntimeException('cannot boot'));
    $broken = new RuntimeRouteReader($router, $this->root);

    $graph = new Graph;
    (new RouteExtractor($broken))->extract(ProjectFiles::for($this->root), $graph);

    expect($graph->node('route:GET:/static-only'))->not->toBeNull();

    unlink($this->root.'/routes/web.php');
    rmdir($this->root.'/routes');
});
