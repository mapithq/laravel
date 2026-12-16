<?php

use Mapit\Extractors\BladeExtractor;
use Mapit\Extractors\RouteExtractor;
use Mapit\Graph\Graph;
use Mapit\Support\ProjectFiles;

/** @return array<string, string> ui_element id => label, for one view */
function formElementIds(string $blade, string $routes = ''): array
{
    $root = sys_get_temp_dir().'/mapit-form-'.bin2hex(random_bytes(8));
    mkdir("{$root}/resources/views", recursive: true);
    mkdir("{$root}/routes");
    file_put_contents("{$root}/resources/views/orders.blade.php", $blade);
    file_put_contents("{$root}/routes/web.php", "<?php\n{$routes}");

    try {
        $graph = new Graph;
        (new RouteExtractor)->extract(ProjectFiles::for($root), $graph); // the route domains come from it
        (new BladeExtractor)->extract(ProjectFiles::for($root), $graph);
    } finally {
        unlink("{$root}/resources/views/orders.blade.php");
        unlink("{$root}/routes/web.php");
        rmdir("{$root}/routes");
        rmdir("{$root}/resources/views");
        rmdir("{$root}/resources");
        rmdir($root);
    }

    $ids = [];
    foreach ($graph->nodes() as $node) {
        if ($node->type->value === 'ui_element') {
            $ids[$node->id] = $node->label;
        }
    }
    ksort($ids);

    return $ids;
}

it('keeps the form id when the only submit button sits outside the form', function () {
    expect(formElementIds('<form id="f" method="POST" action="/orders">@csrf</form><button form="f">Send</button>'))
        ->toBe(['ui_element:orders:form:POST:/orders' => 'Send']);
});

it('numbers a button that joined a form after the buttons that were there', function () {
    $blade = '<button form="f">Before</button><form id="f" method="POST" action="/orders">@csrf<button>Inside</button></form>';

    expect(formElementIds($blade))->toBe([
        'ui_element:orders:button:POST:/orders' => 'Inside',
        'ui_element:orders:button:POST:/orders~2' => 'Before',
    ]);
});

it('numbers a joined button after a button that submits to another route domain', function () {
    $blade = '<button form="f">Before</button><form id="f" method="POST" action="/orders">@csrf</form>'
        .'<form method="POST" action="https://admin.example.test/orders">@csrf<button>Admin</button></form>'
        .'<form id="g" method="POST" action="/orders">@csrf<button>Inside</button></form><button form="g">After</button>';

    $routes = "use Illuminate\\Support\\Facades\\Route;\nRoute::domain('admin.example.test')->group(fn () => Route::post('/orders', fn () => 1));";

    expect(formElementIds($blade, $routes))->toBe([
        'ui_element:orders:button:POST:/orders' => 'Inside',
        'ui_element:orders:button:POST:/orders~2' => 'Admin',
        'ui_element:orders:button:POST:/orders~3' => 'After',
        'ui_element:orders:form:POST:/orders' => 'Before',
    ]);
});
