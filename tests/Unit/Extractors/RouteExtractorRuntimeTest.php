<?php

use AbdullahDheir\Mapit\Extractors\RouteExtractor;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Routes\RouteDefinition;
use AbdullahDheir\Mapit\Routes\RuntimeRouteReader;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\Runtime\RuntimeComponent;
use AbdullahDheir\Mapit\Tests\Support\Runtime\RuntimeController;
use Illuminate\Routing\Controller;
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

it('keeps package and framework routes as vendor route nodes, without analysing their controllers', function () {
    Route::get('/rt/own', [RuntimeController::class, 'index']);
    Route::middleware('web')->get('/rt/vendor', [Controller::class, 'getMiddleware']);

    $graph = runtimeScan($this->root);

    $own = $graph->node('route:GET:/rt/own');
    expect($own)->not->toBeNull()->and($own->meta)->not->toHaveKey('vendor');

    $vendor = $graph->node('route:GET:/rt/vendor');
    expect($vendor)->not->toBeNull()
        ->and($vendor->meta['vendor'])->toBeTrue()
        ->and($vendor->meta['package'])->toBe('laravel/framework')
        ->and($vendor->file)->toBeNull()
        ->and($vendor->evidence[0]->file)->toStartWith('vendor/laravel/framework/');

    $action = $graph->node('controller_action:Illuminate\Routing\Controller@getMiddleware');
    expect($action->meta['vendor'])->toBeTrue()
        ->and($action->meta['package'])->toBe('laravel/framework')
        ->and($action->file)->toBeNull()->and($action->line)->toBeNull();

    $outgoing = collect($graph->edges())->where('from', $action->id);
    expect($outgoing)->toBeEmpty();
    expect(collect($graph->edges())->where('from', $vendor->id)->pluck('type.value')->sort()->values()->all())
        ->toBe(['handled_by', 'protected_by']);
});

it('reads Route::view and Route::redirect from the booted router', function () {
    mkdir($this->root.'/routes');
    file_put_contents($this->root.'/routes/web.php', implode("\n", [
        '<?php',
        "Route::view('/rt/view', 'rt.page')->name('rt.view');",
        "Route::redirect('/rt/old', '/rt/index', 301);",
        "Route::get('/rt/index', fn () => 'x');",
        '',
    ]));
    Route::view('/rt/view', 'rt.page')->name('rt.view');
    Route::redirect('/rt/old', '/rt/index', 301);
    Route::get('/rt/index', fn () => 'x');

    $graph = runtimeScan($this->root);

    $view = $graph->node('route:GET:/rt/view');
    expect($view->meta['view'])->toBe('rt.page')
        ->and($view->file)->toBe('routes/web.php')->and($view->line)->toBe(2)
        ->and($graph->node('page:rt.page'))->not->toBeNull();
    expect(collect($graph->edges())->where('from', $view->id)->pluck('type.value')->sort()->values()->all())
        ->not->toContain('handled_by')->toContain('renders');

    // `Route::redirect` registers every verb of this Laravel (newer ones add QUERY), so the id depends on the version.
    $redirectId = 'route:'.implode('|', RouteDefinition::normalizeMethods(Router::$verbs)).':/rt/old';
    $redirect = $graph->node($redirectId);
    expect($redirect->meta['redirect'])->toBe('/rt/index')->and($redirect->meta['status'])->toBe(301);
    $edge = collect($graph->edges())->first(fn ($e) => $e->from === $redirectId && $e->type->value === 'navigates_to');
    expect($edge->to)->toBe('route:GET:/rt/index')->and($edge->evidence[0]->line)->toBe(3);

    unlink($this->root.'/routes/web.php');
    rmdir($this->root.'/routes');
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

it('takes the verbs of Route::any from the installed framework when the app has one', function () {
    $dir = $this->root.'/vendor/laravel/framework/src/Illuminate/Routing';
    mkdir($dir, 0777, true);
    file_put_contents($dir.'/Router.php', "<?php\nclass Router { public static \$verbs = ['GET', 'HEAD', 'POST', 'QUERY']; }\n");
    mkdir($this->root.'/routes');
    file_put_contents($this->root.'/routes/web.php', "<?php\nRoute::any('/x', fn () => 1);\n");

    $graph = new Graph;
    (new RouteExtractor)->extract(ProjectFiles::for($this->root), $graph);

    expect($graph->node('route:GET|POST|QUERY:/x'))->not->toBeNull();

    unlink($this->root.'/routes/web.php');
    rmdir($this->root.'/routes');
    unlink($dir.'/Router.php');
    foreach (['/vendor/laravel/framework/src/Illuminate/Routing', '/vendor/laravel/framework/src/Illuminate', '/vendor/laravel/framework/src', '/vendor/laravel/framework', '/vendor/laravel', '/vendor'] as $d) {
        rmdir($this->root.$d);
    }
});

it('places a full-page component at its class, not at the trait that makes it invokable', function () {
    require_once __DIR__.'/../../Support/Runtime/Livewire/stubs.php';
    Route::get('/rt/component', RuntimeComponent::class);

    $graph = runtimeScan($this->root);

    $route = $graph->node('route:GET:/rt/component');
    expect($route->meta)->not->toHaveKey('vendor')
        ->and($route->evidence[0]->file)->toBe('tests/Support/Runtime/RuntimeComponent.php')
        ->and($graph->node('page:livewire::'.RuntimeComponent::class))->not->toBeNull()
        ->and($graph->node('controller_action:'.RuntimeComponent::class.'@__invoke'))->toBeNull();
});
