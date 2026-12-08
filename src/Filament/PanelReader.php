<?php

namespace AbdullahDheir\Mapit\Filament;

use AbdullahDheir\Mapit\Controllers\ClassKinds;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * The app's panels, read from the `panel()` method of each `PanelProvider`. A panel
 * without a literal `id()` is skipped: its routes could not be named.
 */
final class PanelReader
{
    private const FEATURES = ['login', 'registration', 'passwordReset', 'emailVerification', 'profile'];

    public function __construct(private readonly ProjectFiles $files, private readonly ClassKinds $kinds) {}

    /**
     * @return list<array{id: string, path: string, domain: ?string, default: bool, features: list<string>, file: string, line: int,
     *     middleware: list<array{name: string, line: int}>, resources: list<string>, pages: list<string>}>
     */
    public function panels(): array
    {
        $classes = $this->classes();
        $panels = [];
        foreach ($classes as $name => [$file, $parent]) {
            $method = $parent === 'Filament\\PanelProvider' ? $this->method($file, $name) : null;
            if ($method !== null && ($panel = $this->panel($method, $file, $classes)) !== null) {
                $panels[] = $panel;
            }
        }

        return $panels;
    }

    /**
     * Names only: holding the declarations would keep every parsed file in memory.
     *
     * @return array<string, array{0: string, 1: ?string}> concrete app classes: file, external parent
     */
    private function classes(): array
    {
        $classes = [];
        foreach ($this->files->app() as $file) {
            foreach ((new NodeFinder)->findInstanceOf($this->files->stmts($file), Stmt\Class_::class) as $class) {
                $name = $class->namespacedName?->toString();
                if ($name !== null && ! $class->isAbstract() && $class->extends !== null) {
                    $classes[$name] = [$file, $this->kinds->externalParent($name)];
                }
            }
        }

        return $classes;
    }

    private function method(string $file, string $class): ?Stmt\ClassMethod
    {
        $node = (new NodeFinder)->findFirst($this->files->stmts($file), static fn (Node $n): bool => $n instanceof Stmt\Class_
            && $n->namespacedName?->toString() === $class);

        return $node instanceof Stmt\Class_ ? $node->getMethod('panel') : null;
    }

    private function panel(Stmt\ClassMethod $method, string $file, array $classes): ?array
    {
        $panel = [
            'id' => null, 'path' => '', 'domain' => null, 'default' => false, 'features' => [],
            'file' => $file, 'line' => $method->name->getStartLine(),
            'middleware' => [], 'resources' => [], 'pages' => [],
        ];
        $auth = [];
        $calls = (new NodeFinder)->findInstanceOf($method->stmts ?? [], Expr\MethodCall::class);
        // The tree nests a chain inside out; source order is the order of the method names.
        usort($calls, static fn (Expr\MethodCall $a, Expr\MethodCall $b): int => $a->name->getStartFilePos() <=> $b->name->getStartFilePos());

        foreach ($calls as $call) {
            $name = $call->name instanceof Identifier ? $call->name->toString() : '';
            $first = ($call->args[0] ?? null) instanceof Node\Arg ? $call->args[0]->value : null;
            $literal = $first instanceof String_ ? $first->value : null;

            match (true) {
                $name === 'id' => $panel['id'] = $literal,
                $name === 'path' => $panel['path'] = $literal ?? '',
                $name === 'domain' => $panel['domain'] = $literal,
                $name === 'default' => $panel['default'] = true,
                in_array($name, self::FEATURES, true) => $panel['features'][] = $name,
                $name === 'middleware' => $panel['middleware'] = [...$panel['middleware'], ...$this->classList($first)],
                $name === 'authMiddleware' => $auth = [...$auth, ...$this->classList($first)],
                $name === 'resources', $name === 'pages' => $panel[$name] = [...$panel[$name], ...array_column($this->classList($first), 'name')],
                $name === 'discoverResources' => $panel['resources'] = [...$panel['resources'], ...$this->discover($call, $classes, 'Filament\\Resources\\Resource')],
                $name === 'discoverPages' => $panel['pages'] = [...$panel['pages'], ...$this->discover($call, $classes, 'Filament\\Pages\\')],
                default => null,
            };
        }
        if ($panel['id'] === null) {
            return null;
        }
        $panel['middleware'] = [...$panel['middleware'], ...$auth];
        $panel['resources'] = array_values(array_unique($panel['resources']));
        $panel['pages'] = array_values(array_unique($panel['pages']));
        sort($panel['features'], SORT_STRING);

        return $panel;
    }

    /** @return list<array{name: string, line: int}> */
    private function classList(?Expr $expr): array
    {
        $list = [];
        foreach ($expr instanceof Expr\Array_ ? $expr->items : [] as $item) {
            $name = ClassKinds::classConstant($item->value) ?? ($item->value instanceof String_ ? $item->value->value : null);
            if ($name !== null) {
                $list[] = ['name' => $name, 'line' => $item->getStartLine()];
            }
        }

        return $list;
    }

    /** `discoverResources(in: ..., for: 'App\Filament\Resources')`: app classes of that kind under the namespace. */
    private function discover(Expr\MethodCall $call, array $classes, string $base): array
    {
        $namespace = null;
        foreach ($call->args as $position => $arg) {
            if ($arg instanceof Node\Arg && ($arg->name?->toString() === 'for' || ($arg->name === null && $position === 1))) {
                $namespace = $arg->value instanceof String_ ? trim($arg->value->value, '\\') : null;
            }
        }
        if ($namespace === null) {
            return [];
        }

        $found = [];
        foreach ($classes as $name => [, $parent]) {
            if (str_starts_with($name, "{$namespace}\\") && $parent !== null
                && ($parent === $base || (str_ends_with($base, '\\') && str_starts_with($parent, $base)))) {
                $found[] = $name;
            }
        }
        sort($found, SORT_STRING);

        return $found;
    }
}
