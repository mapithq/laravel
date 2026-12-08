<?php

use AbdullahDheir\Mapit\Extractors\RouteExtractor;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;

function accessGraph(string $app = 'middleware'): Graph
{
    $graph = new Graph;
    (new RouteExtractor)->extract(ProjectFiles::for(__DIR__."/../../Fixtures/apps/{$app}"), $graph);

    return $graph;
}

function edgeFrom(Graph $graph, string $from, string $to): ?Edge
{
    foreach ($graph->edges() as $edge) {
        if ($edge->from === $from && $edge->to === $to) {
            return $edge;
        }
    }

    return null;
}

it('reads spatie roles and permissions from the middleware class', function () {
    $graph = accessGraph();
    $posts = $graph->node('route:GET:/posts')->meta;

    expect($posts['roles'])->toBe(['author', 'editor'])
        ->and($posts['abilities'])->toBe(['create'])
        ->and($posts['access'][1])->toMatchArray(['mode' => 'role', 'roles' => ['editor', 'author'], 'guard' => 'web', 'confidence' => 'certain', 'via' => 'spatie'])
        ->and($graph->node('route:GET:/publish')->meta['access'][0])->toMatchArray(['mode' => 'permission', 'abilities' => ['publish']]);
});

it('expands groups', function () {
    $access = accessGraph()->node('route:GET:/admin')->meta['access'];

    expect(array_column($access, 'mode'))->toBe(['auth', 'can'])
        ->and($access[1])->toMatchArray(['middleware' => 'middleware:group:backoffice', 'abilities' => ['view-backoffice']]);
});

it('only infers a role from the name of an unknown alias', function () {
    $meta = accessGraph()->node('route:GET:/mystery')->meta;

    expect($meta['access'][0])->toMatchArray(['mode' => 'role', 'roles' => ['boss'], 'confidence' => 'inferred', 'via' => 'alias-name'])
        ->and($meta)->not->toHaveKey('roles');
});

it('links can: middleware to the policy, inferred when the model comes from a parameter name', function () {
    $graph = accessGraph();
    $guessed = edgeFrom($graph, 'route:GET:/posts/{post}', 'policy:App\Policies\PostPolicy');
    $named = edgeFrom($graph, 'route:GET:/posts', 'policy:App\Policies\PostPolicy');

    expect($guessed->confidence->value)->toBe('inferred')
        ->and($guessed->meta)->toMatchArray(['ability' => 'update', 'via' => 'variable-name'])
        ->and($named->confidence->value)->toBe('certain')
        ->and($named->meta)->toMatchArray(['ability' => 'create', 'via' => 'convention'])
        ->and(edgeFrom($graph, 'route:GET:/posts/{post}', 'middleware:can')->meta['abilities'])->toBe(['update']);
});

it('reads a kernel group that applies a role', function () {
    $meta = accessGraph('middleware-kernel')->node('route:GET:/staff')->meta;

    expect($meta['roles'])->toBe(['staff'])
        ->and(array_column($meta['access'], 'mode'))->toContain('auth', 'role');
});
