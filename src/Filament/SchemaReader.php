<?php

namespace AbdullahDheir\Mapit\Filament;

use AbdullahDheir\Mapit\Controllers\ClassKinds;
use AbdullahDheir\Mapit\Controllers\MethodAnalyzer;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;

/**
 * The fields, columns, filters and actions a `form()`, `table()`, `infolist()` or
 * `getHeaderActions()` method declares, following the app's own helpers that build
 * them. Names that are not string literals are skipped.
 */
final class SchemaReader
{
    private const GROUPS = [
        'recordActions' => 'record', 'actions' => 'record', 'bulkActions' => 'bulk',
        'toolbarActions' => 'toolbar', 'headerActions' => 'header',
    ];

    private const COMPONENTS = [
        'Filament\\Forms\\Components\\' => 'fields',
        'Filament\\Tables\\Columns\\' => 'columns',
        'Filament\\Tables\\Filters\\' => 'filters',
        'Filament\\Infolists\\Components\\' => 'entries',
    ];

    /** `make('...')` on these is a heading, not a field. */
    private const LAYOUT = ['Section', 'Grid', 'Fieldset', 'Tabs', 'Tab', 'Group', 'Wizard', 'Step', 'Split', 'Card', 'Actions'];

    /** @var array{fields: list<string>, columns: list<string>, filters: list<string>, entries: list<string>} */
    private array $names;

    /** @var list<FilamentAction> */
    private array $actions;

    /** @var array<string, true> */
    private array $seen;

    public function __construct(private readonly MethodAnalyzer $analyzer, private readonly ClassKinds $kinds) {}

    /**
     * @param  string|null  $group  the group of actions the method returns directly
     * @return array{fields: list<string>, columns: list<string>, filters: list<string>, entries: list<string>, actions: list<FilamentAction>}
     */
    public function read(string $class, string $method, ?string $group = null): array
    {
        $this->names = ['fields' => [], 'columns' => [], 'filters' => [], 'entries' => []];
        $this->actions = $this->seen = [];
        $this->follow($class, $method, $group);

        return array_map(static fn (array $n): array => array_values(array_unique($n)), $this->names) + ['actions' => $this->actions];
    }

    private function follow(string $class, string $method, ?string $group): void
    {
        $key = strtolower("{$class}@{$method}");
        $found = isset($this->seen[$key]) ? null : $this->analyzer->find($class, $method);
        if ($found === null) {
            return;
        }
        $this->seen[$key] = true;
        foreach ($found['node']->stmts ?? [] as $stmt) {
            $this->walk($stmt, $class, $found['file'], $group);
        }
    }

    private function walk(Node $node, string $class, string $file, ?string $group): void
    {
        if (! $node instanceof Expr\MethodCall && ! $node instanceof Expr\StaticCall) {
            foreach ($node->getSubNodeNames() as $name) {
                foreach (is_array($node->$name) ? $node->$name : [$node->$name] as $child) {
                    if ($child instanceof Node) {
                        $this->walk($child, $class, $file, $group);
                    }
                }
            }

            return;
        }

        [$root, $calls] = $this->flatten($node);
        $first = $calls[0] ?? null;
        $name = $first === null || ! $first->name instanceof Identifier ? null : $first->name->toString();

        if ($root instanceof Name && $name !== null) {
            $target = in_array($root->toLowerString(), ['self', 'static'], true) ? $class : $root->toString();
            $short = substr(strrchr('\\'.$target, '\\'), 1);

            if ($name === 'make' && $this->isAction($target)) {
                if ($group !== null) {
                    $this->action($short, $group, $calls, $class, $file);
                }

                return;
            }
            if ($name === 'make' && str_starts_with($target, 'Filament\\')) {
                $this->component($target, $short, $first);
            } else {
                // The app's own helper, `make()` included, may build more of the schema.
                $this->follow($target, $name, $group);
            }
        } elseif ($root instanceof Expr\Variable && $root->name === 'this' && $name !== null) {
            $this->follow($class, $name, $group);
        } elseif ($root instanceof Expr) {
            $this->walk($root, $class, $file, $group);
        }

        foreach ($calls as $call) {
            $own = $call->name instanceof Identifier ? (self::GROUPS[$call->name->toString()] ?? $group) : $group;
            foreach ($call->args as $arg) {
                $this->walk($arg, $class, $file, $own);
            }
        }
    }

    /** @return array{0: Name|Expr, 1: list<Expr\MethodCall|Expr\StaticCall>} what the chain starts from, and its calls in order */
    private function flatten(Expr $expr): array
    {
        $calls = [];
        while ($expr instanceof Expr\MethodCall) {
            array_unshift($calls, $expr);
            $expr = $expr->var;
        }
        if ($expr instanceof Expr\StaticCall) {
            array_unshift($calls, $expr);
            $expr = $expr->class;
        }

        return [$expr, $calls];
    }

    private function isAction(string $class): bool
    {
        $base = str_starts_with($class, 'Filament\\') ? $class : ($this->kinds->externalParent($class) ?? '');

        return str_starts_with($base, 'Filament\\') && str_ends_with($base, 'Action');
    }

    private function component(string $class, string $short, Expr\StaticCall $make): void
    {
        $name = $this->literal($make, 0);
        if ($name === null || in_array($short, self::LAYOUT, true)) {
            return;
        }
        foreach (self::COMPONENTS as $namespace => $bucket) {
            if (str_starts_with($class, $namespace)) {
                $this->names[$bucket][] = $name;
            }
        }
    }

    /** @param  list<Expr\MethodCall|Expr\StaticCall>  $calls */
    private function action(string $short, string $group, array $calls, string $class, string $file): void
    {
        $make = $calls[0];
        // A built-in action is named after its class; a computed name is unknown.
        $name = $make->args === []
            ? (in_array($short, ['Action', 'BulkAction'], true) ? null : lcfirst(preg_replace('/(Bulk)?Action$/', '', $short)))
            : $this->literal($make, 0);
        if ($name === null || $name === '') {
            return;
        }

        $label = $ability = $handler = null;
        $fields = [];
        foreach (array_slice($calls, 1) as $call) {
            $method = $call->name instanceof Identifier ? $call->name->toString() : '';
            $value = ($call->args[0] ?? null) instanceof Node\Arg ? $call->args[0]->value : null;
            match ($method) {
                'label' => $label = $this->literal($call, 0),
                'authorize' => $ability = $this->literal($call, 0),
                'action' => $handler = $value instanceof FunctionLike ? $value : $this->literal($call, 0),
                'schema', 'form' => $fields = $value === null ? [] : $this->fieldsIn($value),
                default => null,
            };
        }

        $this->actions[] = new FilamentAction($name, $short, $group, $label, $ability, $handler, $fields, $class, $file, $make->getStartLine());
    }

    /** @return list<string> */
    private function fieldsIn(Expr $expr): array
    {
        $outer = $this->names;
        $this->names['fields'] = [];
        $this->walk($expr, '', '', null);
        $fields = $this->names['fields'];
        $this->names = $outer;

        return $fields;
    }

    private function literal(Expr\MethodCall|Expr\StaticCall $call, int $position): ?string
    {
        $arg = $call->args[$position] ?? null;

        return $arg instanceof Node\Arg && $arg->value instanceof String_ ? $arg->value->value : null;
    }
}
