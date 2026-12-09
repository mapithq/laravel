<?php

use AbdullahDheir\Mapit\Inertia\RoutePattern;
use AbdullahDheir\Mapit\Inertia\Scan\JsLexer;
use AbdullahDheir\Mapit\Inertia\Scan\ScriptCall;
use AbdullahDheir\Mapit\Inertia\Scan\ScriptScanner;

it('does not read a call inside a string, a comment or a template literal', function () {
    $code = "// router.get('/a')\n/* router.get('/b') */\nconst s = \"router.get('/c')\"\nconst t = `router.get('/d')`\nrouter.get('/real')";

    $calls = ScriptScanner::scan($code)['calls'];

    expect(array_map(fn (ScriptCall $call) => $call->url, $calls))->toBe(['/real'])
        ->and($calls[0]->line)->toBe(5);
});

it('tells a regular expression from a division', function () {
    $tokens = JsLexer::tokens('a = b / c; d = /x[/]y/g.test(e)');
    $types = array_map(fn (array $token) => $token[0], $tokens);

    expect(in_array(JsLexer::RE, $types, true))->toBeTrue()
        ->and(array_count_values($types)[JsLexer::RE])->toBe(1);
});

it('classifies a URL as literal, pattern or dynamic', function (string $expression, string $kind, string $url) {
    expect(ScriptScanner::url($expression))->toBe([$kind, $url]);
})->with([
    'string' => ["'/orders'", 'literal', '/orders'],
    'template without holes' => ['`/orders`', 'literal', '/orders'],
    'template with a hole' => ['`/orders/${id}/edit`', 'pattern', '/orders/{}/edit'],
    'concatenation' => ["'/orders/' + id", 'pattern', '/orders/{}'],
    'variable' => ['next', 'dynamic', 'next'],
    'call' => ['fn(1)', 'dynamic', 'fn(1)'],
    'ziggy' => ["route('orders.index')", 'route', 'orders.index'],
    'ziggy with a parameter' => ["route('orders.show', order.id)", 'route', 'orders.show'],
    'ziggy with a variable name' => ['route(name)', 'dynamic', 'route(name)'],
]);

it('reads the verb, the options and the owner of a call', function () {
    $code = <<<'JS'
    const form = useForm({})
    function save() {
        form.put('/account', { only: ['user'] })
    }
    const go = () => router.visit('/x', { method: 'post' })
    JS;

    $scan = ScriptScanner::scan($code);

    expect($scan['forms'])->toBe(['form'])
        ->and($scan['calls'][0])->toEqual(new ScriptCall('PUT', 'literal', '/account', ['user'], 3, 'save'))
        ->and($scan['calls'][1])->toEqual(new ScriptCall('POST', 'literal', '/x', [], 5, 'go'));
});

it('does not take another object for the router', function () {
    expect(ScriptScanner::scan("axios.get('/api')\nthis.items.get('/x')\nfoo.router.get('/y')")['calls'])->toBe([]);
});

it('matches a URL with holes to route URIs', function (string $pattern, string $uri, bool $matches) {
    expect(RoutePattern::matches($pattern, $uri))->toBe($matches);
})->with([
    ['/orders/{}', 'orders/{order}', true],
    ['/orders/{}', 'orders/archive', true],
    ['/orders/{}', 'orders', false],
    ['/orders/{}/invoice', 'orders/{order}/invoice', true],
    ['/orders/{}/invoice', 'orders/{order}/refund', false],
    ['/a-{}', 'a-1', true],
    ['/a-{}', 'b-1', false],
]);
