<?php

use AbdullahDheir\Mapit\Extractors\RouteExtractor;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Middleware\MiddlewareRegistry;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

function registryFor(string $app): MiddlewareRegistry
{
    return new MiddlewareRegistry(ProjectFiles::for(__DIR__."/../../Fixtures/apps/{$app}"));
}

function middlewareGraph(string $app): Graph
{
    $graph = new Graph;
    (new RouteExtractor)->extract(ProjectFiles::for(__DIR__."/../../Fixtures/apps/{$app}"), $graph);

    return $graph;
}

it('resolves aliases registered in bootstrap/app.php and by the framework', function () {
    $registry = registryFor('middleware');

    expect($registry->resolve('admin'))->toMatchArray(['class' => 'App\Http\Middleware\EnsureAdmin', 'via' => 'registered', 'file' => 'bootstrap/app.php', 'line' => 13])
        ->and($registry->resolve('can'))->toMatchArray(['class' => 'Illuminate\Auth\Middleware\Authorize', 'via' => 'framework', 'file' => null])
        ->and($registry->resolve('App\Http\Middleware\TrackVisit'))->toMatchArray(['via' => 'fqcn'])
        ->and($registry->resolve('unknown.alias'))->toBeNull();
});

it('builds groups the way the framework does', function () {
    $registry = registryFor('middleware');
    $names = fn (string $group) => array_column($registry->group($group)['members'], 'middleware');

    expect($names('backoffice'))->toBe(['auth', 'admin', 'can'])
        ->and($registry->group('backoffice')['members'][2]['parameters'])->toBe(['view-backoffice'])
        ->and($names('web'))->toContain('Illuminate\Session\Middleware\StartSession', 'App\Http\Middleware\TrackVisit')
        ->and($names('web'))->not->toContain('Illuminate\Routing\Middleware\SubstituteBindings')
        ->and($names('reports'))->toBe(['verified'])
        ->and($registry->group('reports')['partial'])->toBeTrue()
        ->and($registry->group('nope'))->toBeNull();
});

it('reads the Kernel of older apps instead of the framework defaults', function () {
    $registry = registryFor('middleware-kernel');

    expect($registry->resolve('auth'))->toMatchArray(['class' => 'App\Http\Middleware\Authenticate', 'via' => 'registered', 'file' => 'app/Http/Kernel.php'])
        ->and($registry->resolve('role')['class'])->toBe('Spatie\Permission\Middlewares\RoleMiddleware')
        ->and($registry->resolve('guest'))->toBeNull()
        ->and(array_column($registry->group('staff')['members'], 'middleware'))->toBe(['auth', 'role']);
});

it('puts the class, source and members on middleware nodes', function () {
    $graph = middlewareGraph('middleware');
    $expected = ExpectedGraph::fromFile(__DIR__.'/../../Fixtures/apps/middleware/EXPECTED.md');
    $report = ExpectedGraph::diff('middleware', $expected->nodeIds('middleware'), ExpectedGraph::actualNodeIds($graph, 'middleware'))
        .$expected->locationReport($graph, 'middleware');

    expect($report)->toBe('', "\n".$report)
        ->and($graph->node('middleware:admin')->meta)->toMatchArray(['class' => 'App\Http\Middleware\EnsureAdmin', 'via' => 'registered'])
        // Schema section 6: a registered group's id is `group:<name>`, however the route names it.
        ->and($graph->node('middleware:group:backoffice')->meta['group'])->toBe('backoffice')
        ->and($graph->node('middleware:group:backoffice')->meta['members'])->toHaveCount(3)
        ->and($graph->node('middleware:unknown.alias')->meta)->toBe([]);
});
