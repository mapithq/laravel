<?php

use Mapit\Support\PhpParserFactory;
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

// An app scanned on PHP 8.4 or 8.5 can use syntax that an old php-parser cannot lex. php-parser
// below 5.2 throws a RangeException on `private(set)` under PHP 8.4; below 5.6 the same happens
// for `|>` and `(void)` under PHP 8.5. That would abort the whole scan, so composer.json requires
// a php-parser that knows the syntax of every PHP version Mapit supports.
it('parses syntax from newer PHP versions without throwing', function (string $code) {
    $parsed = PhpParserFactory::parse($code);

    expect($parsed->hasErrors())->toBeFalse()
        ->and($parsed->stmts)->not->toBeEmpty();
})->with([
    'property hooks (8.4)' => '<?php class A { public string $name { get => $this->name; set => strtoupper($value); } }',
    'asymmetric visibility (8.4)' => '<?php class A { public private(set) int $count = 0; }',
    'new without parentheses (8.4)' => '<?php $x = new A()->run();',
    'pipe operator (8.5)' => '<?php $r = "a" |> strtoupper(...);',
    'void cast (8.5)' => '<?php (void) f();',
]);
