<?php

use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Impact\AmbiguousTarget;
use AbdullahDheir\Mapit\Impact\TargetResolver;

function targetGraph(): Graph
{
    $graph = new Graph;
    $add = fn (string $id, ?string $file = null, array $meta = []) => $graph->addNode(
        makeNode($id, NodeType::fromId($id), $file, $file === null ? null : 1, meta: $meta)
    );
    $add('model:App\Models\Order', 'app/Models/Order.php');
    $add('model:App\Legacy\Order', 'app/Legacy/Order.php');
    $add('service:App\Services\OrderService', 'app/Services/OrderService.php');
    $add('controller_action:App\Http\Controllers\OrderController@store', 'app/Http/Controllers/OrderController.php');
    $add('controller_action:App\Http\Controllers\OrderController@show', 'app/Http/Controllers/OrderController.php');
    $add('route:POST:/orders', 'routes/web.php', ['name' => 'orders.store']);
    $add('table:orders', 'database/migrations/create_orders.php');
    $add('page:checkout', 'resources/views/checkout.blade.php');

    return $graph;
}

/** @return list<string> `id` or `id::method` */
function targets(string $target): array
{
    return array_map(
        static fn (array $s): string => $s['id'].($s['method'] === null ? '' : '::'.$s['method']),
        (new TargetResolver)->resolve($target, targetGraph(), '/home/dev/shop'),
    );
}

it('resolves each kind of target', function (string $target, array $expected) {
    expect(targets($target))->toBe($expected);
})->with([
    'node id' => ['page:checkout', ['page:checkout']],
    'route name' => ['orders.store', ['route:POST:/orders']],
    'relative file' => ['resources/views/checkout.blade.php', ['page:checkout']],
    'absolute file' => ['/home/dev/shop/app/Models/Order.php', ['model:App\Models\Order']],
    'Windows separators' => ['app\Models\Order.php', ['model:App\Models\Order']],
    'class' => ['App\Models\Order', ['model:App\Models\Order']],
    'class with leading backslash, any case' => ['\app\models\order', ['model:App\Models\Order']],
    'controller class' => ['App\Http\Controllers\OrderController', [
        'controller_action:App\Http\Controllers\OrderController@show',
        'controller_action:App\Http\Controllers\OrderController@store',
    ]],
    'action' => ['App\Http\Controllers\OrderController@store', ['controller_action:App\Http\Controllers\OrderController@store']],
    'short action' => ['OrderController@store', ['controller_action:App\Http\Controllers\OrderController@store']],
    'service method' => ['OrderService@create', ['service:App\Services\OrderService::create']],
    'table' => ['orders', ['table:orders']],
    'short class' => ['OrderService', ['service:App\Services\OrderService']],
    'nothing' => ['Nope', []],
]);

it('refuses to guess between two classes with the same short name', function () {
    expect(fn () => targets('Order'))->toThrow(AmbiguousTarget::class);

    try {
        targets('Order');
    } catch (AmbiguousTarget $e) {
        expect($e->candidates)->toBe(['App\Legacy\Order', 'App\Models\Order']);
    }
});
