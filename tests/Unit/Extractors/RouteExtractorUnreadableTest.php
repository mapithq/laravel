<?php

use Mapit\Extractors\RouteExtractor;
use Mapit\Graph\Graph;
use Mapit\Scanner;
use Mapit\Support\ProjectFiles;
use Mapit\Tests\Support\ExpectedGraph;

/*
 * A domain or a group prefix that is not a literal (ADR 0034): the route keeps the domain as the
 * source spells it, and a prefix that cannot be read is never dropped. Invented app `unreadable-routes`
 * for the mechanics; the `multi-domain` fixture for the ground truth.
 */

const UNREADABLE_FIXTURE = __DIR__.'/../../Fixtures/apps/unreadable-routes';

function scanUnreadable(): Graph
{
    $graph = new Graph;
    (new RouteExtractor)->extract(ProjectFiles::for(UNREADABLE_FIXTURE), $graph);

    return $graph;
}

/** @return list<string> */
function routeIds(Graph $graph): array
{
    $ids = array_values(array_filter(
        ExpectedGraph::actualNodeIds($graph, 'route'),
        static fn (string $id): bool => ! str_starts_with($id, 'route:?:'),
    ));
    sort($ids, SORT_STRING);

    return $ids;
}

it('spells a domain as the source says it and never merges it with a route that has none', function () {
    $graph = scanUnreadable();

    $plain = $graph->node('route:GET:/login');
    $env = $graph->node('route:GET:env(REPORTS_DOMAIN)/login');

    expect($plain->meta)->not->toHaveKey('domain')->and($plain->meta['view'])->toBe('login')
        ->and($env->meta['domain'])->toBe('env(REPORTS_DOMAIN)')
        ->and($env->meta['domain_source'])->toBe('env:REPORTS_DOMAIN')
        ->and($env->meta['view'])->toBe('reports-login')
        ->and($env->line)->toBe(8)
        ->and($plain->line)->toBe(5);
});

it('reads env(), config() and any other domain expression, with its source', function () {
    $graph = scanUnreadable();

    expect($graph->node('route:GET:env(REPORTS_DOMAIN)/summary')->meta['domain_source'])->toBe('env:REPORTS_DOMAIN')
        ->and($graph->node('route:GET:config(app.admin_domain)/users')->meta)
        ->toMatchArray(['domain' => 'config(app.admin_domain)', 'domain_source' => 'config:app.admin_domain'])
        ->and($graph->node('route:GET:?/audit')->meta)
        ->toMatchArray(['domain' => '?', 'domain_source' => 'expression']);
});

it('lets an inner domain replace an unreadable one, as Laravel does, and lists wildcard parameters', function () {
    $graph = scanUnreadable();

    expect($graph->node('route:GET:shop.example.test/inner'))->not->toBeNull()
        ->and($graph->node('route:GET:shop.example.test/inner')->meta['domain_source'])->toBe('literal')
        ->and($graph->node('route:GET:env(REPORTS_DOMAIN)/outer'))->not->toBeNull()
        ->and($graph->node('route:GET:{tenant}.example.test/dashboard')->meta)
        ->toMatchArray(['domain_source' => 'literal', 'domain_params' => ['tenant']])
        ->and($graph->node('route:GET:/login')->meta)->not->toHaveKeys(['domain_source', 'domain_params']);
});

it('keeps a prefix that is not a literal as an unreadable segment, in every way a prefix is written', function () {
    $graph = scanUnreadable();

    expect(routeIds($graph))->toContain(
        'route:GET:/{?}/offers',          // Route::prefix(call)->group
        'route:GET:/{?}/v2/plans',        // a readable prefix nested in it
        'route:GET:/{locale}/{?}/cart',   // env() inside a literal parameter prefix
        'route:GET:env(REPORTS_DOMAIN)/{?}/mixed', // Route::group(['prefix' => call, 'domain' => env()])
        'route:GET:/{?}/status',          // config()
        'route:GET:/{?}/invoices',        // a resource in the group
        'route:GET:/{?}/chained',         // Route::prefix(call)->get()
        'route:GET:/a/{?}/tail',          // a literal then an unreadable prefix
        'route:GET:/{?}/ping',            // withRouting(apiPrefix: call)
    );
});

it('marks such a route, says where the prefix came from, and leaves the others alone', function () {
    $graph = scanUnreadable();

    expect($graph->node('route:GET:/{?}/offers')->meta)->toMatchArray(['uri_unreadable' => true, 'prefix_source' => 'expression'])
        ->and($graph->node('route:GET:/{locale}/{?}/cart')->meta['prefix_source'])->toBe('env:SHOP_PREFIX')
        ->and($graph->node('route:GET:/{?}/status')->meta['prefix_source'])->toBe('config:app.api_prefix')
        ->and($graph->node('route:GET:/{?}/ping')->meta['uri_unreadable'])->toBeTrue()
        ->and($graph->node('route:GET:/login')->meta)->not->toHaveKeys(['uri_unreadable', 'prefix_source']);
});

it('never puts a route with an unreadable prefix at a bare URI', function () {
    $ids = routeIds(scanUnreadable());

    expect($ids)->not->toContain('route:GET:/offers')
        ->and($ids)->not->toContain('route:GET:/v2/plans')
        ->and($ids)->not->toContain('route:GET:/status')
        ->and($ids)->not->toContain('route:GET:/tail')
        ->and($ids)->not->toContain('route:GET:/ping')
        ->and($ids)->not->toContain('route:GET:/cart');
});

it('lists exactly the routes of the fixture', function () {
    expect(routeIds(scanUnreadable()))->toBe([
        'route:GET:/a/{?}/tail',
        'route:GET:/login',
        'route:GET:/{?}/chained',
        'route:GET:/{?}/invoices',
        'route:GET:/{?}/offers',
        'route:GET:/{?}/ping',
        'route:GET:/{?}/status',
        'route:GET:/{?}/tail',
        'route:GET:/{?}/v2/plans',
        'route:GET:/{locale}/{?}/cart',
        'route:GET:?/audit',
        'route:GET:config(app.admin_domain)/users',
        'route:GET:env(REPORTS_DOMAIN)/login',
        'route:GET:env(REPORTS_DOMAIN)/outer',
        'route:GET:env(REPORTS_DOMAIN)/reports',
        'route:GET:env(REPORTS_DOMAIN)/summary',
        'route:GET:env(REPORTS_DOMAIN)/{?}/mixed',
        'route:GET:shop.example.test/inner',
        'route:GET:{tenant}.example.test/dashboard',
    ]);
});

it('does not match a link to such a route by its URI, but still by its name', function () {
    $graph = Scanner::staticOnly()->scan(UNREADABLE_FIXTURE)->graph;

    $targets = [];
    foreach ($graph->edges() as $edge) {
        if ($edge->type->value === 'navigates_to' && str_starts_with($edge->from, 'ui_element:links:')) {
            $targets[$edge->from][] = $edge->to;
        }
    }

    expect($targets['ui_element:links:link:GET:/offers'])->toBe(['route:?:/offers'])
        ->and($targets['ui_element:links:link:GET:/login'])->toBe(['route:GET:/login'])
        ->and($graph->node('route:GET:/{?}/offers'))->not->toBeNull();

    $byName = collect($graph->edges())->first(fn ($e) => $e->type->value === 'navigates_to' && $e->to === 'route:GET:/{?}/offers');
    expect($byName)->not->toBeNull()->and($byName->from)->toStartWith('ui_element:links:');
});

it('reads the route layer of the multi-domain fixture as EXPECTED.md says, apart from what then: adds', function () {
    $graph = new Graph;
    (new RouteExtractor)->extract(ProjectFiles::for(__DIR__.'/../../Fixtures/apps/multi-domain'), $graph);

    $expected = ExpectedGraph::fromFile(__DIR__.'/../../Fixtures/apps/multi-domain/EXPECTED.md')->nodeIds('route');
    $expected = array_values(array_filter($expected, static fn (string $id): bool => ! str_starts_with($id, 'route:?:') && $id !== 'route:GET:/{locale}/v2/faq'));
    sort($expected, SORT_STRING);

    expect(routeIds($graph))->toBe($expected)
        ->and($graph->node('route:GET:/{?}/offers')->line)->toBe(35)
        ->and($graph->node('route:GET:/login')->meta['view'])->toBe('login')
        ->and($graph->node('route:GET:env(REPORTS_DOMAIN)/login')->meta['view'])->toBe('reports-login')
        ->and($graph->node('route:GET:env(REPORTS_DOMAIN)/login')->line)->toBe(27);
});
