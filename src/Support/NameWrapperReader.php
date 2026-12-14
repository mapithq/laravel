<?php

namespace Mapit\Support;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\Node\VariadicPlaceholder;

/**
 * Reads one app function and says whether it is a `view()` or `route()` wrapper (ADR 0037).
 *
 * The body may hold plain assignments and must end in one `return`. What is read is the
 * first argument handed to `view()` / `route()`, as a list of parts:
 *  - a literal, a zero-argument app function that returns only a literal, or `config('k', 'default')`;
 *  - the first parameter, or the first parameter after `Str::startsWith($p, P) ? str_replace(P, R, $p) : $p`.
 * It must be literals, then the parameter. Anything else (a condition, a call on the parameter,
 * a second use) is not a wrapper, and a call to it is left as it is today.
 */
final class NameWrapperReader
{
    /** @var array<string, list<array<string, mixed>>|null> */
    private array $env = [];

    private function __construct(private readonly AppFunctions $functions, private readonly string $param) {}

    /** @param  array{name: string, file: string, node: Stmt\Function_}  $declaration */
    public static function read(AppFunctions $functions, array $declaration, string $sink): ?NameWrapper
    {
        $function = $declaration['node'];
        $first = $function->params[0] ?? null;
        if ($first === null || $first->variadic || $first->byRef || ! $first->var instanceof Expr\Variable || ! is_string($first->var->name)) {
            return null;
        }
        $names = array_map(static fn ($p): ?string => $p->var instanceof Expr\Variable && is_string($p->var->name) ? $p->var->name : null, $function->params);

        $reader = new self($functions, $first->var->name);
        $reader->env[$reader->param] = [['param']];

        $stmts = array_values(array_filter($function->stmts ?? [], static fn (Stmt $s): bool => ! $s instanceof Stmt\Nop));
        $return = array_pop($stmts);
        if (! $return instanceof Stmt\Return_ || $return->expr === null) {
            return null;
        }
        foreach ($stmts as $stmt) {
            if (! $stmt instanceof Stmt\Expression || ! $stmt->expr instanceof Expr\Assign
                || ! $stmt->expr->var instanceof Expr\Variable || ! is_string($stmt->expr->var->name)) {
                return null;
            }
            $reader->env[$stmt->expr->var->name] = $reader->parts($stmt->expr->expr);
        }

        $expr = $return->expr;
        $guard = null;
        if ($sink === 'route' && $expr instanceof Expr\Ternary && $expr->if !== null && self::isString($expr->else, '')
            && $expr->cond instanceof Expr\StaticCall && $expr->cond->class instanceof Name && $expr->cond->class->getLast() === 'Route'
            && $expr->cond->name instanceof Identifier && $expr->cond->name->toLowerString() === 'has') {
            $guard = self::arguments($expr->cond->getArgs())[0] ?? null;
            $expr = $expr->if;
            if ($guard === null) {
                return null;
            }
        }
        if (! $expr instanceof Expr\FuncCall || ! $expr->name instanceof Name || $expr->name->getLast() !== $sink) {
            return null;
        }
        $args = self::arguments($expr->getArgs());
        $parts = isset($args[0]) ? $reader->parts($args[0]) : null;
        if ($parts === null || ($guard !== null && $reader->parts($guard) !== $parts)) {
            return null;
        }

        $last = array_pop($parts);
        $prefix = '';
        $unreadable = false;
        foreach ($parts as $part) {
            if ($part[0] === 'lit') {
                $prefix .= $part['value'];
            } elseif ($part[0] === 'unknown') {
                $unreadable = true;
            } else {
                return null;
            }
        }
        if ($last === null || ! in_array($last[0], ['param', 'strip'], true)) {
            return null;
        }
        // Stripped and added back must be the same prefix, or the result is not `<prefix>.<name>`.
        if ($last[0] === 'strip' && ! $unreadable && ($last['prefix'] === '' || $last['prefix'] !== $prefix)) {
            return null;
        }
        $paramsIndex = null;
        if ($sink === 'route' && ($args[1] ?? null) instanceof Expr\Variable && is_string($args[1]->name)) {
            $index = array_search($args[1]->name, $names, true);
            $paramsIndex = is_int($index) && $index > 0 ? $index : null;
        }

        return new NameWrapper(
            $declaration['name'], $sink, $prefix,
            $last[0] === 'strip' ? $last['prefix'] : null, $last[0] === 'strip' ? $last['replace'] : null,
            $guard !== null,
            $sink === 'view' && $stmts === [] && $guard === null && $last[0] === 'param' && $reader->direct($args[0]),
            $paramsIndex, $declaration['file'], $function->getStartLine(), $unreadable,
        );
    }

    /**
     * @return list<array<string, mixed>> atoms: `['lit', 'value' => s]`, `['param']`, `['strip', 'prefix' => P, 'replace' => R]`,
     *                                    `['unknown']` for anything that is not read (a call, a property, another variable)
     */
    private function parts(Expr $expr): array
    {
        if ($expr instanceof String_) {
            return [['lit', 'value' => $expr->value]];
        }
        if ($expr instanceof Expr\Variable) {
            return (is_string($expr->name) ? ($this->env[$expr->name] ?? null) : null) ?? [['unknown']];
        }
        if ($expr instanceof Expr\BinaryOp\Concat) {
            return $this->merge([...$this->parts($expr->left), ...$this->parts($expr->right)]);
        }
        if ($expr instanceof Expr\FuncCall && $expr->name instanceof Name) {
            $args = self::arguments($expr->getArgs());
            $name = $expr->name->getLast();
            if ($args === [] && ($constant = $this->functions->constant($name)) !== null) {
                return [['lit', 'value' => $constant]];
            }
            $default = AppFunctions::literalOrDefault($expr);

            return $default === null ? [['unknown']] : [['lit', 'value' => $default]];
        }
        if ($expr instanceof Expr\Ternary && $expr->if !== null) {
            return $this->strip($expr) ?? [['unknown']];
        }

        return [['unknown']];
    }

    /** `Str::startsWith($p, P) ? str_replace(P, R, $p) : $p` where `$p` is still the parameter. */
    private function strip(Expr\Ternary $ternary): ?array
    {
        $cond = $ternary->cond;
        $args = match (true) {
            $cond instanceof Expr\StaticCall && $cond->class instanceof Name && $cond->class->getLast() === 'Str'
                && $cond->name instanceof Identifier && $cond->name->toLowerString() === 'startswith' => self::arguments($cond->getArgs()),
            $cond instanceof Expr\FuncCall && $cond->name instanceof Name && strtolower($cond->name->getLast()) === 'str_starts_with' => self::arguments($cond->getArgs()),
            default => [],
        };
        $replace = $ternary->if;
        if (count($args) !== 2 || ! $replace instanceof Expr\FuncCall || ! $replace->name instanceof Name || strtolower($replace->name->getLast()) !== 'str_replace') {
            return null;
        }
        $replaced = self::arguments($replace->getArgs());
        $prefix = $this->literal($args[1]);
        $search = isset($replaced[0]) ? $this->literal($replaced[0]) : null;
        $with = isset($replaced[1]) ? $this->literal($replaced[1]) : null;
        $param = [['param']];

        if ($prefix === null || $prefix !== $search || $with === null || count($replaced) !== 3
            || $this->parts($args[0]) !== $param || $this->parts($replaced[2]) !== $param || $this->parts($ternary->else) !== $param) {
            return null;
        }

        return [['strip', 'prefix' => $prefix, 'replace' => $with]];
    }

    /** The string an expression is made of when it is only literals. */
    private function literal(Expr $expr): ?string
    {
        $string = '';
        foreach ($this->parts($expr) as $part) {
            if ($part[0] !== 'lit') {
                return null;
            }
            $string .= $part['value'];
        }

        return $string;
    }

    /** Adjacent literals become one. */
    private function merge(array $parts): array
    {
        $merged = [];
        foreach ($parts as $part) {
            $last = array_key_last($merged);
            if ($part[0] === 'lit' && $last !== null && $merged[$last][0] === 'lit') {
                $merged[$last] = ['lit', 'value' => $merged[$last]['value'].$part['value']];

                continue;
            }
            $merged[] = $part;
        }

        return $merged;
    }

    /** True when the name passed on is written out in the `return`: literals and the parameter, no function call. */
    private function direct(Expr $expr): bool
    {
        return match (true) {
            $expr instanceof String_ => true,
            $expr instanceof Expr\Variable => $expr->name === $this->param,
            $expr instanceof Expr\BinaryOp\Concat => $this->direct($expr->left) && $this->direct($expr->right),
            default => false,
        };
    }

    private static function isString(?Expr $expr, string $value): bool
    {
        return $expr instanceof String_ && $expr->value === $value;
    }

    /**
     * Positional arguments only; a named, spread or missing one ends the list.
     *
     * @param  array<Arg|VariadicPlaceholder>  $args
     * @return list<Expr>
     */
    private static function arguments(array $args): array
    {
        $list = [];
        foreach ($args as $arg) {
            if (! $arg instanceof Arg || $arg->unpack || $arg->name !== null) {
                break;
            }
            $list[] = $arg->value;
        }

        return $list;
    }
}
