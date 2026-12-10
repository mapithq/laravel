<?php

use AbdullahDheir\Mapit\Doctor\Doctor;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\NodeType;

const AUTH_RULE = [['middleware' => 'middleware:auth', 'mode' => 'auth', 'roles' => [], 'abilities' => [], 'confidence' => 'certain', 'via' => 'framework']];

function routeTo(Graph $graph, string $method, string $uri, string $name, string $action, bool $auth, int $line): void
{
    $id = "route:{$method}:{$uri}";
    $graph->addNode(makeNode($id, NodeType::Route, 'routes/api.php', $line, meta: array_filter(['uri' => $uri, 'methods' => [$method], 'name' => $name, 'access' => $auth ? AUTH_RULE : null])));
    $graph->addNode(makeNode("controller_action:App\\Http\\Controllers\\AuthController@{$action}", NodeType::ControllerAction, meta: ['class' => 'App\\Http\\Controllers\\AuthController', 'method' => $action]));
    $graph->addEdge(makeEdge($id, "controller_action:App\\Http\\Controllers\\AuthController@{$action}", EdgeType::HandledBy));
}

it('does not ask a login route to require auth', function () {
    $graph = new Graph;
    routeTo($graph, 'POST', '/login', 'login', 'login', false, 1);
    routeTo($graph, 'POST', '/logout', 'logout', 'logout', true, 2);
    routeTo($graph, 'GET', '/me', 'me', 'me', true, 3);

    expect(array_filter((new Doctor)->diagnose($graph), fn ($p) => $p->code === 'missing_auth'))->toBe([]);
});

it('asks for auth only when the open route has at least two protected siblings', function () {
    $graph = new Graph;
    routeTo($graph, 'GET', '/profile', 'profile', 'show', false, 1);
    routeTo($graph, 'PUT', '/profile', 'profile.update', 'update', true, 2);

    expect(array_filter((new Doctor)->diagnose($graph), fn ($p) => $p->code === 'missing_auth'))->toBe([]);

    routeTo($graph, 'DELETE', '/profile', 'profile.destroy', 'destroy', true, 3);

    expect(array_values(array_map(fn ($p) => $p->node, array_filter((new Doctor)->diagnose($graph), fn ($p) => $p->code === 'missing_auth'))))
        ->toBe(['route:GET:/profile']);
});

it('counts a route whose page a panel registers as reachable', function () {
    $graph = new Graph;
    $graph->addNode(makeNode('route:GET:/admin/users', NodeType::Route, 'app/Filament/UserResource.php', 9, meta: ['uri' => '/admin/users', 'methods' => ['GET']]));
    $graph->addNode(makeNode('route:GET:/admin/stale', NodeType::Route, 'routes/web.php', 3, meta: ['uri' => '/admin/stale', 'methods' => ['GET']]));
    $graph->addNode(makeNode('page:livewire::App\\Filament\\ManageUsers', NodeType::Page));
    $graph->addNode(makeNode('panel:admin', NodeType::Panel));
    $graph->addEdge(makeEdge('route:GET:/admin/users', 'page:livewire::App\\Filament\\ManageUsers', EdgeType::Renders));
    $graph->addEdge(makeEdge('panel:admin', 'page:livewire::App\\Filament\\ManageUsers', EdgeType::Registers));

    expect(array_values(array_map(fn ($p) => $p->node, array_filter((new Doctor)->diagnose($graph), fn ($p) => $p->code === 'orphaned_route'))))
        ->toBe(['route:GET:/admin/stale']);
});
