<?php

namespace AbdullahDheir\Mapit\Middleware;

use AbdullahDheir\Mapit\Detect\StackDetector;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * Which class a middleware alias is and what a group contains, read statically
 * (ADR 0014): `withMiddleware()` in `bootstrap/app.php` on top of the framework
 * defaults (Laravel 11+), else the properties of `app/Http/Kernel.php`. Values
 * that are not literals are left out, and the group is marked `partial`.
 */
final class MiddlewareRegistry
{
    private const BOOTSTRAP = 'bootstrap/app.php';

    private const KERNEL = 'app/Http/Kernel.php';

    /** @var array<string, array{class: string, via: string, file: string|null, line: int|null}> */
    private array $aliases = [];

    /** @var array<string, list<string>> group => middleware as written, `auth` or `can:x` */
    private array $groups = [];

    /** @var array<string, array{file: string, line: int}> */
    private array $groupAt = [];

    /** @var array<string, true> */
    private array $partial = [];

    public function __construct(private readonly ProjectFiles $files)
    {
        $configure = $this->call(self::BOOTSTRAP, 'configure');
        $kernel = is_file($files->path(self::KERNEL));

        if (! $configure && $kernel) {
            $this->readKernel();

            return;
        }

        foreach (FrameworkMiddleware::ALIASES as $alias => $class) {
            $this->aliases[$alias] = ['class' => $class, 'via' => 'framework', 'file' => null, 'line' => null];
        }
        $this->readBootstrap(FrameworkMiddleware::groups((new StackDetector)->detect($files->root())->laravelMajor));
    }

    /**
     * @param  string  $name  an alias or a class, without parameters
     * @return array{class: string, via: string, file: string|null, line: int|null}|null
     */
    public function resolve(string $name): ?array
    {
        return $this->aliases[$name]
            ?? (str_contains($name, '\\') ? ['class' => ltrim($name, '\\'), 'via' => 'fqcn', 'file' => null, 'line' => null] : null);
    }

    /** @return array{members: list<array{middleware: string, parameters: list<string>}>, partial: bool, file: string|null, line: int|null}|null */
    public function group(string $name): ?array
    {
        if (! isset($this->groups[$name])) {
            return null;
        }

        $members = array_map(static function (string $member): array {
            [$base, $parameters] = array_pad(explode(':', $member, 2), 2, '');

            return ['middleware' => $base, 'parameters' => $parameters === '' ? [] : explode(',', $parameters)];
        }, $this->groups[$name]);

        return [
            'members' => $members,
            'partial' => isset($this->partial[$name]),
            'file' => $this->groupAt[$name]['file'] ?? null,
            'line' => $this->groupAt[$name]['line'] ?? null,
        ];
    }

    private function call(string $file, string $method): ?Node
    {
        if (! is_file($this->files->path($file))) {
            return null;
        }

        return (new NodeFinder)->findFirst($this->files->stmts($file), static fn (Node $n): bool => ($n instanceof MethodCall || $n instanceof Expr\StaticCall)
            && $n->name instanceof Node\Identifier && $n->name->toString() === $method);
    }

    private function readKernel(): void
    {
        foreach ((new NodeFinder)->findInstanceOf($this->files->stmts(self::KERNEL), Stmt\Property::class) as $property) {
            $name = $property->props[0]->name->toString();
            $default = $property->props[0]->default;
            if (! $default instanceof Expr\Array_) {
                continue;
            }
            foreach ($default->items as $item) {
                $key = $this->literal($item->key);
                if ($key === null) {
                    continue;
                }
                if ($name === 'middlewareGroups') {
                    $this->groups[$key] = $this->names($item->value, $key);
                    $this->groupAt[$key] = ['file' => self::KERNEL, 'line' => $item->getStartLine()];
                } elseif (in_array($name, ['middlewareAliases', 'routeMiddleware'], true)) {
                    $this->alias($key, $item->value, self::KERNEL, $item->getStartLine());
                }
            }
        }
    }

    /**
     * Replays the calls in the order the framework applies them
     * (`Configuration\Middleware::getMiddlewareGroups()`), not the order written.
     *
     * @param  array<string, list<string>>  $groups  framework defaults
     */
    private function readBootstrap(array $groups): void
    {
        $this->groups = $groups;

        $with = $this->call(self::BOOTSTRAP, 'withMiddleware');
        if (! $with instanceof MethodCall) {
            return;
        }
        $calls = (new NodeFinder)->find($with->getArgs(), static fn (Node $n): bool => $n instanceof MethodCall && $n->name instanceof Node\Identifier);
        usort($calls, static fn (MethodCall $a, MethodCall $b): int => $a->name->getStartFilePos() <=> $b->name->getStartFilePos());

        $changes = ['replace' => [], 'remove' => [], 'prepend' => [], 'append' => []];
        foreach ($calls as $call) {
            $method = $call->name->toString();
            $args = [];
            foreach ($call->getArgs() as $position => $arg) {
                $args[$arg->name?->toString() ?? $position] = $arg->value;
            }
            $line = $call->name->getStartLine();
            $group = $this->literal($args['group'] ?? $args[0] ?? null);

            if ($method === 'alias' && ($args[0] ?? $args['aliases'] ?? null) instanceof Expr\Array_) {
                foreach (($args[0] ?? $args['aliases'])->items as $item) {
                    $key = $this->literal($item->key);
                    if ($key !== null) {
                        $this->alias($key, $item->value, self::BOOTSTRAP, $item->getStartLine());
                    }
                }
            } elseif ($method === 'web' || $method === 'api') {
                foreach (['append', 'prepend', 'remove'] as $position => $kind) {
                    $value = $args[$kind] ?? $args[$position] ?? null;
                    if ($value !== null) {
                        $changes[$kind][] = [$method, $this->names($value, $method), $line];
                    }
                }
                $replace = $args['replace'] ?? $args[3] ?? null;
                foreach ($replace instanceof Expr\Array_ ? $replace->items : [] as $item) {
                    $changes['replace'][] = [$method, [$this->literal($item->key), $this->literal($item->value)], $line];
                }
            } elseif ($group !== null) {
                $value = $args[1] ?? $args['middleware'] ?? $args['replace'] ?? null;
                if ($method === 'group' && $value !== null) {
                    $this->groups[$group] = $this->names($value, $group);
                    $this->groupAt[$group] = ['file' => self::BOOTSTRAP, 'line' => $line];
                } elseif (in_array($method, ['appendToGroup', 'prependToGroup', 'removeFromGroup'], true) && $value !== null) {
                    $kind = ['appendToGroup' => 'append', 'prependToGroup' => 'prepend', 'removeFromGroup' => 'remove'][$method];
                    $changes[$kind][] = [$group, $this->names($value, $group), $line];
                } elseif ($method === 'replaceInGroup') {
                    $changes['replace'][] = [$group, [$this->literal($args['search'] ?? $args[1] ?? null), $this->literal($args['replace'] ?? $args[2] ?? null)], $line];
                }
            } elseif ($method === 'statefulApi') {
                $changes['prepend'][] = ['api', ['Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful'], $line];
            } elseif ($method === 'throttleApi') {
                $changes['prepend'][] = ['api', ['throttle:'.($this->literal($args['limiter'] ?? $args[0] ?? null) ?? 'api')], $line];
            } elseif ($method === 'authenticateSessions') {
                $changes['append'][] = ['web', ['auth.session'], $line];
            }
        }

        foreach ($changes as $kind => $list) {
            foreach ($list as [$group, $names, $line]) {
                $current = $this->groups[$group] ?? [];
                $this->groups[$group] = array_values(array_unique(match ($kind) {
                    'append' => [...$current, ...$names],
                    'prepend' => [...$names, ...$current],
                    'remove' => array_diff($current, $names),
                    'replace' => array_map(static fn (string $m): string => $m === $names[0] && $names[1] !== null ? $names[1] : $m, $current),
                }));
                $this->groupAt[$group] ??= ['file' => self::BOOTSTRAP, 'line' => $line];
            }
        }
    }

    private function alias(string $alias, Expr $value, string $file, int $line): void
    {
        $class = $this->literal($value);
        if ($class === null) {
            unset($this->aliases[$alias]); // overridden by something unreadable: unknown, not the default

            return;
        }
        $this->aliases[$alias] = ['class' => ltrim($class, '\\'), 'via' => 'registered', 'file' => $file, 'line' => $line];
    }

    /** @return list<string> the literal names in a string, `X::class` or array of them */
    private function names(Expr $expr, string $group): array
    {
        if ($expr instanceof Expr\Array_) {
            return array_merge([], ...array_map(fn ($item): array => $this->names($item->value, $group), $expr->items));
        }
        $name = $this->literal($expr);
        if ($name === null) {
            $this->partial[$group] = true;

            return [];
        }

        return [ltrim($name, '\\')];
    }

    private function literal(?Expr $expr): ?string
    {
        return match (true) {
            $expr instanceof String_ => $expr->value,
            $expr instanceof Expr\ClassConstFetch && $expr->class instanceof Node\Name && $expr->name instanceof Node\Identifier && $expr->name->toString() === 'class' => $expr->class->toString(),
            $expr instanceof Expr\BinaryOp\Concat => ($l = $this->literal($expr->left)) !== null && ($r = $this->literal($expr->right)) !== null ? $l.$r : null,
            default => null,
        };
    }
}
