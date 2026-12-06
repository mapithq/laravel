<?php

use AbdullahDheir\Mapit\Support\PhpParserFactory;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;

const CONTROLLERS = __DIR__.'/../../Fixtures/apps/shop/app/Http/Controllers';

it('shares one parser instance', function () {
    expect(PhpParserFactory::parser())->toBe(PhpParserFactory::parser());
});

it('resolves class names and type hints to fully qualified names', function () {
    $parsed = PhpParserFactory::parse(file_get_contents(CONTROLLERS.'/OrderController.php'));

    expect($parsed->hasErrors())->toBeFalse();

    $class = (new NodeFinder)->findFirstInstanceOf($parsed->stmts, Class_::class);
    expect($class->namespacedName->toString())->toBe('App\Http\Controllers\OrderController')
        ->and($class->extends->toString())->toBe('App\Http\Controllers\Controller');

    $store = (new NodeFinder)->findFirst($parsed->stmts, fn ($n) => $n instanceof ClassMethod && $n->name->toString() === 'store');
    $types = array_map(fn ($param) => $param->type->toString(), $store->params);

    expect($types)->toBe(['App\Http\Requests\StoreOrderRequest', 'App\Services\OrderService'])
        ->and($store->returnType->toString())->toBe('Illuminate\Http\RedirectResponse');
});

it('keeps the name as written in the source', function () {
    $parsed = PhpParserFactory::parse(file_get_contents(CONTROLLERS.'/OrderController.php'));

    $names = (new NodeFinder)->find($parsed->stmts, fn ($n) => $n instanceof Name\FullyQualified && $n->toString() === 'App\Models\Order');

    expect($names)->not->toBeEmpty()
        ->and($names[0]->getAttribute('originalName')->toString())->toBe('Order');
});

it('returns the errors and a partial AST for broken code instead of throwing', function () {
    $parsed = PhpParserFactory::parse("<?php\nnamespace App;\nclass Ok {}\nclass Broken { public function ( }\n");

    expect($parsed->hasErrors())->toBeTrue()
        ->and($parsed->errors)->not->toBeEmpty()
        ->and($parsed->stmts)->not->toBeEmpty();
});
