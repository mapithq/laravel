<?php

use Mapit\Graph\NodeType;
use Mapit\Resolve\RouteMatch;
use Mapit\Resolve\RouteMatcher;

/** @param  list<array{0: string, 1?: string|null, 2?: array<string, mixed>}>  $routes  uri, domain, extra meta */
function matcher(array $routes): RouteMatcher
{
    $nodes = [];
    foreach ($routes as $route) {
        [$uri, $domain, $extra] = $route + [1 => null, 2 => []];
        $nodes[] = makeNode('route:GET:'.$domain.$uri, NodeType::Route, meta: array_filter(['methods' => ['GET'], 'uri' => $uri, 'domain' => $domain, ...$extra]));
    }

    return new RouteMatcher($nodes);
}

function linked(RouteMatch $match): array
{
    return [array_keys($match->targets), $match->inferred];
}

it('takes the one route with no domain, whatever the host', function (?string $host) {
    $match = matcher([['/login']])->match('GET', '/login', $host);

    expect($match->targets)->toBe(['route:GET:/login' => null])->and($match->inferred)->toBeFalse();
})->with([null, '?', 'shop.example.test', 'env(REPORTS_DOMAIN)']);

it('takes a domain route only on a host that fits it', function () {
    $matcher = matcher([['/users', 'admin.example.test'], ['/dashboard', '{tenant}.example.test']]);

    expect($matcher->match('GET', '/users', 'admin.example.test')->targets)->toBe(['route:GET:admin.example.test/users' => 'domain-match'])
        ->and($matcher->match('GET', '/users', 'ADMIN.example.test')->inferred)->toBeFalse()
        ->and($matcher->match('GET', '/users', 'shop.example.test')->targets)->toBe([])
        ->and($matcher->match('GET', '/dashboard', 'acme.example.test')->targets)->toBe(['route:GET:{tenant}.example.test/dashboard' => 'domain-match'])
        ->and($matcher->match('GET', '/dashboard', '{store}.example.test')->targets)->not->toBe([])
        ->and($matcher->match('GET', '/dashboard', 'a.b.example.test')->targets)->toBe([])
        ->and($matcher->match('GET', '/dashboard', 'example.test')->targets)->toBe([]);
});

it('never fits an env() or ? domain to a literal host', function () {
    $matcher = matcher([['/reports', 'env(REPORTS_DOMAIN)'], ['/audit', '?']]);

    expect($matcher->match('GET', '/reports', 'reports.example.test')->targets)->toBe([])
        ->and($matcher->match('GET', '/reports', 'env(REPORTS_DOMAIN)')->targets)->not->toBe([])
        ->and($matcher->match('GET', '/audit', '?'))->inferred->toBeTrue();
});

it('links both, inferred, when a route of the host and one with no domain fit', function () {
    $matcher = matcher([['/help'], ['/help', 'shop.example.test'], ['/help', 'admin.example.test']]);

    $match = $matcher->match('GET', '/help', 'shop.example.test');

    expect($match->targets)->toBe(['route:GET:/help' => null, 'route:GET:shop.example.test/help' => 'domain-match'])
        ->and($match->inferred)->toBeTrue();
});

it('chooses no route when more than three fit', function () {
    $matcher = matcher([['/x'], ['/x', 'a.example.test'], ['/x', '{a}.example.test'], ['/x', 'a.{b}.test'], ['/x', '{a}.{b}.test']]);

    $match = $matcher->match('GET', '/x', 'a.example.test');

    expect($match->targets)->toBe([])->and($match->several)->toHaveCount(5);
});

it('on an unknown host, takes a lone domain route as inferred and nothing when something else could answer', function () {
    $alone = matcher([['/reports', 'env(REPORTS_DOMAIN)']])->match('GET', '/reports');
    $mixed = matcher([['/login'], ['/login', 'admin.example.test']])->match('GET', '/login');
    $two = matcher([['/login', 'a.example.test'], ['/login', 'b.example.test']])->match('GET', '/login');

    expect($alone->targets)->toBe(['route:GET:env(REPORTS_DOMAIN)/reports' => 'any-domain'])
        ->and($alone->inferred)->toBeTrue()
        ->and($mixed->targets)->toBe([])
        ->and($two->targets)->toBe([]);
});

it('matches a parameter segment to a parameter segment of any name, preferring the same spelling', function () {
    expect(linked(matcher([['/{locale}/faq']])->match('GET', '/{lang}/faq')))->toBe([['route:GET:/{locale}/faq'], false])
        ->and(linked(matcher([['/{locale}/faq'], ['/{lang}/faq']])->match('GET', '/{lang}/faq')))->toBe([['route:GET:/{lang}/faq'], false])
        ->and(matcher([['/{locale}/faq']])->match('GET', '/en/faq')->targets)->toBe([]);
});

it('keeps a domain route written with another parameter name beside a plain exact one', function () {
    $matcher = matcher([['/{id}'], ['/{user}', 'shop.example.test']]);

    expect($matcher->match('GET', '/{id}', 'shop.example.test')->targets)->toHaveCount(2);
});

it('never matches a route under an unreadable prefix, or a placeholder', function () {
    $matcher = matcher([['/{?}/offers', null, ['uri_unreadable' => true]]]);

    expect($matcher->match('GET', '/{?}/offers')->targets)->toBe([])
        ->and($matcher->match('GET', '/{locale}/offers')->targets)->toBe([])
        ->and((new RouteMatcher([makeNode('route:?:/x', NodeType::Route, meta: ['uri' => '/x', 'methods' => ['GET']])]))->match('GET', '/x')->targets)->toBe([]);
});

it('knows which hosts the app serves', function () {
    $domains = ['admin.example.test', '{tenant}.shops.test', '{account}.{tld}'];

    expect(RouteMatcher::serves($domains, 'admin.example.test'))->toBeTrue()
        ->and(RouteMatcher::serves($domains, 'acme.shops.test'))->toBeTrue()
        ->and(RouteMatcher::serves($domains, 'other.test'))->toBeFalse()
        ->and(RouteMatcher::serves($domains, 'admin.example.test.evil.test'))->toBeFalse()
        ->and(RouteMatcher::serves(['{account}.{tld}'], 'google.com'))->toBeFalse()
        ->and(RouteMatcher::serves(['{tenant}.co.uk'], 'other.co.uk'))->toBeFalse()
        ->and(RouteMatcher::serves(['{tenant}.shop.co.uk'], 'acme.shop.co.uk'))->toBeTrue();
});

it('does not take a route for certain when a redirect host overlaps another pattern', function () {
    $matcher = matcher([['/z'], ['/z', '{a}.{b}.test']]);

    $match = $matcher->match('GET', '/z', '{t}.example.test');

    expect($match->targets)->toHaveCount(2)->and($match->inferred)->toBeTrue()
        ->and(matcher([['/z'], ['/z', '{a}.other.test']])->match('GET', '/z', '{t}.example.test')->inferred)->toBeFalse();
});

it('sees that a label with a parameter inside can be a whole-label parameter', function (string $route, bool $overlaps) {
    expect(matcher([['/z'], ['/z', $route]])->match('GET', '/z', '{t}.example.test')->inferred)->toBe($overlaps);
})->with([
    ['shop-{a}.example.test', true],
    ['{a}-shop.example.test', true],
    ['shop-{a}.other.test', false],
]);
