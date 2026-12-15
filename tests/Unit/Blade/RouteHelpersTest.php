<?php

use Mapit\Blade\RouteHelpers;
use Mapit\Blade\Target;
use Mapit\Blade\TargetParser;
use Mapit\Support\ProjectFiles;

function helperTargets(): TargetParser
{
    static $parser = null;

    return $parser ??= new TargetParser(null, RouteHelpers::of(ProjectFiles::for(__DIR__.'/../../Fixtures/apps/app-helpers')));
}

it('reads a call of an app route wrapper as the route name it builds', function (string $value, string $name, ?string $params) {
    $target = helperTargets()->parse($value, bound: ! str_contains($value, '{'));

    expect($target->kind)->toBe(Target::NAME)
        ->and($target->value)->toBe($name)
        ->and($target->params)->toBe($params)
        ->and($target->inferred)->toBeTrue()
        ->and($target->via)->toStartWith('helper:shop');
})->with([
    'the prefix is added' => ["{{ shopRoute('orders.show', \$order) }}", 'panel.orders.show', '$order'],
    'the prefix is already there' => ["{{ shopRoute('panel.orders.show', \$order) }}", 'panel.orders.show', '$order'],
    'a plain wrapper' => ["{{ shopPlainRoute('orders.show', ['order' => 3]) }}", 'panel.orders.show', "['order' => 3]"],
    'no parameters' => ["{{ shopRoute('orders.index') }}", 'panel.orders.index', null],
    'a query string after it' => ["{{ shopRoute('orders.index') }}?page=2", 'panel.orders.index', null],
    'unescaped' => ["{!! shopRoute('orders.index') !!}", 'panel.orders.index', null],
    'the name of the function in any case' => ["{{ SHOPROUTE('orders.index') }}", 'panel.orders.index', null],
    'a full qualified call' => ["{{ \\shopRoute('orders.index') }}", 'panel.orders.index', null],
    'a bound attribute' => ["shopRoute('orders.index')", 'panel.orders.index', null],
]);

it('keeps a call it cannot read as a dynamic target', function (string $value) {
    $target = helperTargets()->parse($value, bound: str_starts_with($value, 'shop'));

    expect($target->kind)->toBe(Target::DYNAMIC)->and($target->value)->toBeNull();
})->with([
    'a variable name' => ['{{ shopRoute($name) }}'],
    'a built name' => ["{{ shopRoute('orders.'.\$action) }}"],
    'a name with no argument' => ['{{ shopRoute() }}'],
    'a function that is not a wrapper' => ["{{ shopRouteIf('orders.show') }}"],
    'a function the app does not declare' => ["{{ elsewhere('orders.show') }}"],
    'an empty name' => ["{{ shopRoute('') }}"],
]);

it('says why a call it cannot read has no name', function (string $value, string $reason) {
    $target = helperTargets()->parse($value);

    expect($target->kind)->toBe(Target::DYNAMIC)->and($target->reason)->toBe($reason)->and($target->via)->toStartWith('helper:shop');
})->with([
    'a variable' => ['{{ shopRoute($name) }}', 'non_literal_argument'],
    'a built string' => ["{{ shopRoute('orders.'.\$a) }}", 'non_literal_argument'],
    'no argument' => ['{{ shopRoute() }}', 'no_argument'],
    'an empty string' => ["{{ shopRoute('') }}", 'no_argument'],
    'a prefix read at run time' => ["{{ shopUserRoute('orders.show') }}", 'prefix_unreadable'],
    'a strip that leaves a space' => ["{{ shopSpacedRoute('panel.orders.show') }}", 'strip_leaves_space'],
]);

it('gives a function that is not a wrapper no reason', function () {
    $target = helperTargets()->parse("{{ shopRouteIf('orders.show') }}");

    expect($target->reason)->toBeNull()->and($target->via)->toBeNull();
});

it('reads both branches of a ternary of wrapper calls', function () {
    $target = helperTargets()->parse("{{ \$a ? shopRoute('orders.show', \$a) : shopRoute('orders.index') }}");

    expect($target->kind)->toBe(Target::DYNAMIC)
        ->and(array_map(fn (Target $t) => [$t->value, $t->via], $target->choices))
        ->toBe([['panel.orders.show', 'helper:shopRoute'], ['panel.orders.index', 'helper:shopRoute']]);
});

it('does not read an app function when the app has no helpers', function () {
    $target = (new TargetParser)->parse("{{ shopRoute('orders.show') }}");

    expect($target->kind)->toBe(Target::DYNAMIC);
});

it('leaves route() and its own wrappers alone', function () {
    $target = helperTargets()->parse("{{ route('panel.orders.show') }}");

    expect($target->kind)->toBe(Target::NAME)->and($target->via)->toBeNull()->and($target->inferred)->toBeFalse();
});

it('keeps the name a strip step builds with a space, as a dynamic target with no edge', function () {
    $target = helperTargets()->parse("{{ shopSpacedRoute('panel.orders.show') }}");

    expect($target->kind)->toBe(Target::DYNAMIC)
        ->and($target->value)->toBe('panel. orders.show')
        ->and($target->reason)->toBe('strip_leaves_space')
        ->and($target->guarded)->toBeTrue()
        ->and($target->call)->toBe("shopSpacedRoute('panel.orders.show')")
        ->and($target->wrapperAt)->toBe('app/helpers.php:65');

    // A call the wrapper can build has no dead name, and a call it cannot read has no name at all.
    expect(helperTargets()->parse("{{ shopSpacedRoute('orders.show') }}")->kind)->toBe(Target::NAME)
        ->and(helperTargets()->parse('{{ shopSpacedRoute($name) }}')->value)->toBeNull();
});
