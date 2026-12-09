<?php

namespace AbdullahDheir\Mapit\Inertia;

use AbdullahDheir\Mapit\Support\ProjectFiles;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * The props every page shares: the array `share()` returns in the app's class that extends
 * `Inertia\Middleware`. Only the literal keys count, as dotted paths down three levels
 * (`auth`, `auth.can`, `auth.can.update`). A spread, a closure or a call is a leaf.
 */
final class SharedProps
{
    private const MIDDLEWARE = 'Inertia\\Middleware';

    private const MAX_DEPTH = 3;

    public function __construct(private readonly ProjectFiles $files) {}

    /** @return list<array{class: string, file: string, line: int, share: int, paths: list<string>}> */
    public function all(): array
    {
        $found = [];
        foreach ($this->files->app() as $file) {
            // The class has to name the base class, so most files fail this cheap test.
            if (! str_contains($this->files->read($file), 'Middleware')) {
                continue;
            }
            foreach ((new NodeFinder)->findInstanceOf($this->files->stmts($file), Stmt\Class_::class) as $class) {
                if ($class->namespacedName === null || $class->extends === null || strcasecmp($class->extends->toString(), self::MIDDLEWARE) !== 0) {
                    continue;
                }
                $share = $this->share($class);
                if ($share !== null) {
                    $found[] = [
                        'class' => $class->namespacedName->toString(), 'file' => $file, 'line' => $class->name?->getStartLine() ?? $class->getStartLine(),
                        'share' => $share['line'], 'paths' => $share['paths'],
                    ];
                }
            }
        }

        return $found;
    }

    /** @return array{line: int, paths: list<string>}|null */
    private function share(Stmt\Class_ $class): ?array
    {
        $method = $class->getMethod('share');
        if ($method === null) {
            return null;
        }

        $paths = [];
        foreach ((new NodeFinder)->findInstanceOf($method->stmts ?? [], Stmt\Return_::class) as $return) {
            foreach ($this->arrays($return->expr) as $array) {
                foreach ($this->paths($array, '', 1) as $path) {
                    $paths[$path] = true;
                }
            }
        }
        $paths = array_keys($paths);
        sort($paths, SORT_STRING);

        return ['line' => $method->name->getStartLine(), 'paths' => $paths];
    }

    /** `return [...]` and `return array_merge(parent::share($request), [...])`. @return list<Expr\Array_> */
    private function arrays(?Expr $expr): array
    {
        if ($expr instanceof Expr\Array_) {
            return [$expr];
        }
        if ($expr instanceof Expr\FuncCall && $expr->name instanceof Node\Name && strtolower($expr->name->toString()) === 'array_merge') {
            return array_values(array_filter(array_map(
                static fn ($arg): ?Expr\Array_ => $arg instanceof Node\Arg && $arg->value instanceof Expr\Array_ ? $arg->value : null,
                $expr->args,
            )));
        }

        return [];
    }

    /** @return list<string> */
    private function paths(Expr\Array_ $array, string $prefix, int $depth): array
    {
        $paths = [];
        foreach ($array->items as $item) {
            if ($item->unpack || ! $item->key instanceof String_) {
                continue;
            }
            $path = $prefix === '' ? $item->key->value : $prefix.'.'.$item->key->value;
            $paths[] = $path;
            if ($item->value instanceof Expr\Array_ && $depth < self::MAX_DEPTH) {
                array_push($paths, ...$this->paths($item->value, $path, $depth + 1));
            }
        }

        return $paths;
    }
}
