<?php

namespace AbdullahDheir\Mapit\Controllers;

use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Routes\ClassLocator;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * Which classes of the app can answer a call on an interface, read statically (ADR 0022):
 * the container bindings in the app's service providers, and when those do not settle it,
 * every class that declares `implements`. A candidate is `certain` only when one
 * unconditional binding names it and nothing else could be bound.
 */
final class Implementations
{
    private const BINDS = ['bind', 'bindif', 'singleton', 'singletonif', 'scoped', 'scopedif', 'instance'];

    private const PROPERTIES = ['bindings', 'singletons'];

    /** @var array<string, list<array{class: string|null, file: string, line: int, conditional: bool, contextual: bool}>>|null */
    private ?array $bindings = null;

    /** @var array<string, array<string, array{file: string, line: int}>>|null interface => class => declaration */
    private ?array $implementors = null;

    public function __construct(
        private readonly ProjectFiles $files,
        private readonly ClassLocator $locator,
        private readonly ClassKinds $kinds,
    ) {}

    /** @return list<array{class: string, file: string, line: int, via: string, confidence: Confidence}> */
    public function of(string $interface): array
    {
        $this->bindings ??= $this->readBindings();
        $found = [];
        $settled = true;
        $default = false;
        $sure = true;

        foreach ($this->bindings[strtolower($interface)] ?? [] as $binding) {
            // `config('x.driver')`, or a closure that builds nothing we can name.
            if ($binding['class'] === null) {
                $settled = false;

                continue;
            }
            $default = $default || ! $binding['contextual'];
            $sure = $sure && ! $binding['conditional'] && ! $binding['contextual'];
            $found[strtolower($binding['class'])] ??= [
                'class' => $binding['class'], 'file' => $binding['file'], 'line' => $binding['line'],
                'via' => $binding['contextual'] ? 'contextual-binding' : 'binding',
            ];
        }
        $certain = $settled && $default && $sure && count($found) === 1;

        if ($found === [] || ! $settled) {
            $this->implementors ??= $this->readImplementors();
            foreach ($this->implementors[strtolower($interface)] ?? [] as $class => $at) {
                $found[strtolower($class)] ??= ['class' => $class, 'via' => 'implements'] + $at;
            }
        }
        ksort($found, SORT_STRING);

        $confidence = $certain ? Confidence::Certain : Confidence::Inferred;

        return array_values(array_map(
            static fn (array $row): array => $row + ['confidence' => $confidence],
            // A bound class outside the app is a real answer, but there is nothing to follow.
            array_filter($found, fn (array $row): bool => $this->kinds->of($row['class']) === ClassKinds::SERVICE),
        ));
    }

    private function readBindings(): array
    {
        $bindings = [];
        foreach ($this->files->app() as $file) {
            if (! str_contains($this->files->read($file), 'ServiceProvider')) {
                continue;
            }
            foreach ((new NodeFinder)->findInstanceOf($this->files->stmts($file), Stmt\Class_::class) as $class) {
                if (! str_ends_with((string) $class->extends?->toString(), 'ServiceProvider')) {
                    continue;
                }
                $this->fromProperties($class, $file, $bindings);
                $this->fromCalls($class, $file, false, $bindings);
            }
        }

        return $bindings;
    }

    private function fromProperties(Stmt\Class_ $class, string $file, array &$bindings): void
    {
        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $prop) {
                if (! in_array($prop->name->toString(), self::PROPERTIES, true) || ! $prop->default instanceof Expr\Array_) {
                    continue;
                }
                foreach ($prop->default->items as $item) {
                    $abstract = ClassKinds::classConstant($item->key);
                    if ($abstract !== null) {
                        $bindings[strtolower($abstract)][] = [
                            'class' => ClassKinds::classConstant($item->value), 'file' => $file,
                            'line' => $item->getStartLine(), 'conditional' => false, 'contextual' => false,
                        ];
                    }
                }
            }
        }
    }

    /** Walks the provider, remembering whether a branch decides if a binding happens. */
    private function fromCalls(Node $node, string $file, bool $conditional, array &$bindings): void
    {
        if ($node instanceof Expr\MethodCall || $node instanceof Expr\StaticCall) {
            $this->binding($node, $file, $conditional, $bindings);
        }
        $conditional = $conditional || $node instanceof Stmt\If_ || $node instanceof Stmt\Switch_
            || $node instanceof Expr\Match_ || $node instanceof Expr\Ternary || $node instanceof Stmt\Foreach_;

        foreach ($node->getSubNodeNames() as $name) {
            foreach (is_array($node->$name) ? $node->$name : [$node->$name] as $child) {
                if ($child instanceof Node) {
                    $this->fromCalls($child, $file, $conditional, $bindings);
                }
            }
        }
    }

    private function binding(Expr\MethodCall|Expr\StaticCall $call, string $file, bool $conditional, array &$bindings): void
    {
        if (! $call->name instanceof Identifier || $call->isFirstClassCallable()) {
            return;
        }
        $method = strtolower($call->name->toString());
        $args = $call->getArgs();
        $contextual = false;

        if ($method === 'give' && $call instanceof Expr\MethodCall) {
            // `->when(X)->needs(I::class)->give(C::class)`
            $needs = $call->var;
            if (! $needs instanceof Expr\MethodCall || ! $needs->name instanceof Identifier || $needs->name->toString() !== 'needs') {
                return;
            }
            [$abstract, $concrete, $contextual] = [ClassKinds::classConstant($needs->getArgs()[0]->value ?? null), $args[0]->value ?? null, true];
        } elseif (in_array($method, self::BINDS, true) && $this->isContainer($call)) {
            [$abstract, $concrete] = [ClassKinds::classConstant($args[0]->value ?? null), $args[1]->value ?? null];
        } else {
            return;
        }
        // `singleton(Foo::class)` binds a class to itself.
        if ($abstract === null || $concrete === null || $this->kinds->of($abstract) !== ClassKinds::CONTRACT) {
            return;
        }

        $classes = $this->concretes($abstract, $concrete);
        foreach ($classes === [] ? [null] : $classes as $class) {
            $bindings[strtolower($abstract)][] = [
                'class' => $class, 'file' => $file, 'line' => $call->name->getStartLine(),
                'conditional' => $conditional || count($classes) > 1, 'contextual' => $contextual,
            ];
        }
    }

    /** `$this->app`, `$app`, `app()` and the `App` facade. */
    private function isContainer(Expr\MethodCall|Expr\StaticCall $call): bool
    {
        if ($call instanceof Expr\StaticCall) {
            return $call->class instanceof Node\Name && in_array($call->class->toString(), ['App', 'Illuminate\Support\Facades\App'], true);
        }
        $on = $call->var;

        return match (true) {
            $on instanceof Expr\Variable => $on->name === 'app',
            $on instanceof Expr\PropertyFetch => $on->name instanceof Identifier && $on->name->toString() === 'app',
            $on instanceof Expr\FuncCall => $on->name instanceof Node\Name && $on->name->getLast() === 'app',
            default => false,
        };
    }

    /** @return list<string> the classes the concrete argument can give */
    private function concretes(string $abstract, Expr $concrete): array
    {
        if (($class = ClassKinds::classConstant($concrete)) !== null) {
            return [$class];
        }
        if ($concrete instanceof Expr\New_) {
            return $concrete->class instanceof Node\Name ? [$concrete->class->toString()] : [];
        }
        if (! $concrete instanceof Expr\Closure && ! $concrete instanceof Expr\ArrowFunction) {
            return [];
        }
        // A closure also builds the dependencies, so only classes that implement the interface count.
        $this->implementors ??= $this->readImplementors();
        $known = array_change_key_case($this->implementors[strtolower($abstract)] ?? []);
        $classes = [];
        foreach ((new NodeFinder)->find([$concrete], static fn (Node $n): bool => $n instanceof Expr\New_ || $n instanceof Expr\ClassConstFetch) as $node) {
            $class = $node instanceof Expr\New_
                ? ($node->class instanceof Node\Name ? $node->class->toString() : null)
                : ClassKinds::classConstant($node);
            if ($class !== null && isset($known[strtolower($class)])) {
                $classes[strtolower($class)] = $class;
            }
        }

        return array_values($classes);
    }

    /** Every class that can be built and declares the interface, itself or through a parent. */
    private function readImplementors(): array
    {
        $implementors = [];
        foreach ($this->files->app() as $file) {
            $source = $this->files->read($file);
            if (! str_contains($source, 'implements') && ! str_contains($source, 'extends')) {
                continue;
            }
            foreach ((new NodeFinder)->findInstanceOf($this->files->stmts($file), Stmt\Class_::class) as $class) {
                if ($class->isAbstract() || $class->namespacedName === null) {
                    continue;
                }
                $name = $class->namespacedName->toString();
                $at = ['file' => $file, 'line' => $class->name->getStartLine()];
                foreach ($this->interfacesOf($class) as $interface) {
                    $implementors[strtolower($interface)][$name] = $at;
                }
            }
        }

        return $implementors;
    }

    /** @return list<string> */
    private function interfacesOf(Stmt\Class_ $class): array
    {
        $queue = [];
        for ($depth = 0; $depth < 10 && $class !== null; $depth++) {
            array_push($queue, ...array_map(strval(...), $class->implements));
            $parent = $class->extends === null ? null : ($this->locator->declaration($class->extends->toString())['node'] ?? null);
            $class = $parent instanceof Stmt\Class_ ? $parent : null;
        }

        $all = [];
        while (($name = array_pop($queue)) !== null) {
            if (isset($all[strtolower($name)])) {
                continue;
            }
            $all[strtolower($name)] = $name;
            $node = $this->locator->declaration($name)['node'] ?? null;
            if ($node instanceof Stmt\Interface_) {
                array_push($queue, ...array_map(strval(...), $node->extends));
            }
        }

        return array_values($all);
    }
}
