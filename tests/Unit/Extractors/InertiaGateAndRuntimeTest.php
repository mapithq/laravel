<?php

use AbdullahDheir\Mapit\Extractors\RouteExtractor;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Routes\RuntimeRouteReader;
use AbdullahDheir\Mapit\Scanner;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use Illuminate\Support\Facades\Route;

/** @param  array<string, string>  $files */
function inertiaGateApp(array $files): string
{
    $root = sys_get_temp_dir().'/mapit-inertia-gate-'.bin2hex(random_bytes(4));
    foreach ($files as $path => $contents) {
        @mkdir(dirname("{$root}/{$path}"), 0777, true);
        file_put_contents("{$root}/{$path}", $contents);
    }

    return $root;
}

function inertiaGateClean(string $root): void
{
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($items as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($root);
}

const INERTIA_GATE_CONTROLLER = <<<'PHP'
<?php

namespace App\Http\Controllers;

use Inertia\Inertia;

class HomeController
{
    public function index()
    {
        return Inertia::render('Home', ['a' => 1]);
    }
}
PHP;

const INERTIA_GATE_ROUTES = <<<'PHP'
<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index']);
Route::inertia('/about', 'About');
PHP;

it('reads no Inertia page in an app that does not require inertia-laravel', function () {
    $root = inertiaGateApp([
        'composer.json' => json_encode(['require' => ['laravel/framework' => '^12.0']]),
        'app/Http/Controllers/HomeController.php' => INERTIA_GATE_CONTROLLER,
        'routes/web.php' => INERTIA_GATE_ROUTES,
        'resources/js/Pages/Home.vue' => '<template/>',
    ]);
    $graph = Scanner::staticOnly()->scan($root)->graph;
    inertiaGateClean($root);

    $pages = array_filter(array_map(fn ($n) => $n->id, $graph->nodes()), fn (string $id) => str_starts_with($id, 'page:inertia::'));

    // The controller's `Inertia::render` is not read without the gate. `Route::inertia` is the package's own macro, so it is.
    expect(array_values($pages))->toBe(['page:inertia::About']);
});

it('gives the same pages when the app requires inertia-laravel', function () {
    $root = inertiaGateApp([
        'composer.json' => json_encode(['require' => ['laravel/framework' => '^12.0', 'inertiajs/inertia-laravel' => '^2.0']]),
        'app/Http/Controllers/HomeController.php' => INERTIA_GATE_CONTROLLER,
        'routes/web.php' => INERTIA_GATE_ROUTES,
        'resources/js/Pages/Home.vue' => '<template/>',
    ]);
    $result = Scanner::staticOnly()->scan($root);
    inertiaGateClean($root);

    $pages = array_map(fn ($n) => $n->id, array_filter($result->graph->nodes(), fn ($n) => str_starts_with($n->id, 'page:inertia::')));
    sort($pages);

    expect($pages)->toBe(['page:inertia::About', 'page:inertia::Home'])
        ->and($result->graph->node('page:inertia::Home')->meta['file_via'])->toBe('convention')
        ->and($result->graph->node('page:inertia::About')->meta['missing_component'])->toBeTrue();
});

it('reads Route::inertia from the booted router, with the props the router kept', function () {
    $root = inertiaGateApp(['routes/web.php' => "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::inertia('/rt/inertia', 'Rt/Page', ['a' => 1]);\n"]);

    // What the package's `Route::inertia()` macro registers (its controller class is not installed here, so the method is spelled out).
    Route::get('/rt/inertia', '\\Inertia\\Controller@__invoke')->defaults('component', 'Rt/Page')->defaults('props', ['a' => 1, 'b' => fn () => 2]);

    $graph = new Graph;
    (new RouteExtractor(new RuntimeRouteReader(app()->make('router'), $root)))->extract(ProjectFiles::for($root), $graph);
    inertiaGateClean($root);

    $edge = collect($graph->edges())->first(fn ($e) => $e->from === 'route:GET:/rt/inertia' && $e->type->value === 'renders');

    expect($edge)->not->toBeNull()
        ->and($edge->to)->toBe('page:inertia::Rt/Page')
        ->and($edge->meta)->toBe(['via' => 'Route::inertia', 'props' => ['a', 'b'], 'props_complete' => true])
        ->and($graph->node('route:GET:/rt/inertia')->meta['inertia'])->toBe('Rt/Page');
});
