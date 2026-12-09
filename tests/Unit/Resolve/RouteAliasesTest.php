<?php

use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Resolve\Resolver;
use AbdullahDheir\Mapit\Resolve\RouteAliases;
use AbdullahDheir\Mapit\Support\ProjectFiles;

const ALIAS_APP = __DIR__.'/../../Fixtures/apps/route-aliases';
const ALIAS_FROM = 'controller_action:App\Http\Controllers\A@show';

function aliasGraph(): Graph
{
    $graph = (new Graph)->addNode(makeNode(ALIAS_FROM, NodeType::ControllerAction));
    foreach ([
        'route:GET:/' => 'welcome',
        'route:GET:/company/dashboard' => 'web.company.dashboard',
        'route:GET:/api/company/dashboard' => 'api.company.dashboard',
        'route:GET:/notifications' => 'web.notifications.index',
        'route:GET:/orders/{order}' => 'web.orders.show',
    ] as $id => $name) {
        $graph->addNode(makeNode($id, NodeType::Route, 'routes/web.php', 3, meta: ['name' => $name, 'methods' => ['GET'], 'uri' => substr($id, 10)]));
    }
    foreach (['home', 'company.dashboard', 'unknown.name'] as $name) {
        $graph->addNode(makeNode("route:?:{$name}", NodeType::Route, null, null, meta: ['name' => $name, 'suffix' => true, 'unresolved' => true], evidence: [ev('resources/js/pages/A.vue', 9)]));
        $graph->addEdge(makeEdge(ALIAS_FROM, "route:?:{$name}", EdgeType::NavigatesTo, evidence: [ev('resources/js/pages/A.vue', 9)]));
    }

    return $graph;
}

it('reads a class constant that maps short names to route names', function () {
    $aliases = RouteAliases::find(ProjectFiles::for(ALIAS_APP), ['welcome', 'web.company.dashboard', 'web.notifications.index', 'web.orders.show']);

    expect(array_keys($aliases))->toBe(['home', 'company.dashboard', 'notifications.index', 'orders.show'])
        ->and($aliases['home']['target'])->toBe('welcome')
        ->and($aliases['home']['file'])->toBe('app/Support/WebRoutes.php')
        ->and($aliases['home']['line'])->toBe(9);
});

it('does not take an array of plain strings for an alias map', function () {
    $aliases = RouteAliases::find(ProjectFiles::for(ALIAS_APP), ['welcome']);

    expect($aliases)->toBe([]);
});

it('resolves a script route name through the alias map, as inferred, where the suffix is ambiguous', function () {
    $result = (new Resolver)->resolve(aliasGraph(), ProjectFiles::for(ALIAS_APP));
    $edges = collect($result->graph->edges())->keyBy(fn ($e) => $e->to);

    expect($edges)->toHaveKeys(['route:GET:/', 'route:GET:/company/dashboard', 'route:?:unknown.name']);
    $home = $edges['route:GET:/'];
    expect($home->confidence)->toBe(Confidence::Inferred)
        ->and($home->meta['resolved_by'])->toBe('alias')
        ->and(collect($home->evidence)->pluck('file')->all())->toContain('app/Support/WebRoutes.php');
});

it('lists only what is still unresolved', function () {
    $result = (new Resolver)->resolve(aliasGraph(), ProjectFiles::for(ALIAS_APP));

    expect(collect($result->unresolved)->pluck('id')->all())->toBe(['route:?:unknown.name']);
});
