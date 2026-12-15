<?php

namespace Mapit\Blade;

use Mapit\Support\StaticFiles;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\PrettyPrinter\Standard;

/**
 * Reads an `href` / `action` value. Anything not written out literally is dynamic:
 * a target is never guessed.
 */
final class TargetParser
{
    public function __construct(private readonly ?string $appUrl = null, private readonly ?RouteHelpers $helpers = null, private readonly ?StaticFiles $static = null) {}

    /**
     * @param  bool  $bound  `:href="..."`: the whole value is PHP
     * @return Target|null null when it leaves the app or goes nowhere (no element)
     */
    public function parse(string $value, bool $bound = false): ?Target
    {
        $value = trim($value);
        if ($bound) {
            return $this->expression($value);
        }
        // One echo, optionally followed by a literal query string or fragment.
        if (preg_match('/^\{\{(?!.*\{\{)(.*)\}\}([?#][^{]*)?$/s', $value, $m)
            || preg_match('/^\{!!(?!.*\{!!)(.*)!!\}([?#][^{]*)?$/s', $value, $m)) {
            return $this->expression($m[1]);
        }
        if (preg_match('/\{\{|\{!!|<\?|^@|^\$/', $value)) {
            return new Target(Target::DYNAMIC);
        }

        return $this->literal($value);
    }

    private function literal(string $value): ?Target
    {
        $value = $this->local($value);
        if ($value === '' || $value[0] === '#' || str_starts_with($value, '//') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $value)) {
            return null;
        }
        $path = trim(preg_split('/[?#]/', $value)[0], '/');
        if ($value[0] === '?') {
            return new Target(Target::DYNAMIC); // the current page
        }

        return new Target($this->static?->isAsset($path) ? Target::ASSET : Target::URI, "/{$path}");
    }

    /** A full URL on the app's own host and base path, as the path it means; anything else unchanged. */
    private function local(string $value): string
    {
        if ($this->appUrl === null || ! preg_match('#^(https?:)?//#i', $value)) {
            return $value;
        }
        $app = parse_url($this->appUrl);
        $url = parse_url($value);
        if (strcasecmp($app['host'] ?? '', $url['host'] ?? '') !== 0 || ($app['port'] ?? null) !== ($url['port'] ?? null)) {
            return $value;
        }

        $base = rtrim($app['path'] ?? '', '/');
        $path = $url['path'] ?? '';
        if ($base !== '' && $path !== $base && ! str_starts_with($path, "{$base}/")) {
            return $value;
        }

        return '/'.ltrim(substr($path, strlen($base)), '/');
    }

    private function expression(string $code): ?Target
    {
        $expr = Expressions::arguments($code)[0] ?? null;
        if ($expr instanceof Expr\Ternary) {
            return new Target(Target::DYNAMIC, choices: $this->choices($expr));
        }

        return $this->call($expr);
    }

    /**
     * Which branch runs is unknown, but the ones written out are real destinations.
     *
     * @return list<Target>
     */
    private function choices(Expr\Ternary $ternary): array
    {
        $choices = [];
        foreach ([$ternary->if, $ternary->else] as $branch) {
            if ($branch instanceof Expr\Ternary) {
                array_push($choices, ...$this->choices($branch));

                continue;
            }
            $literal = Expressions::string($branch);
            $target = $literal !== null ? $this->literal($literal) : $this->call($branch);
            if ($target !== null && $target->kind !== Target::DYNAMIC) {
                $choices[] = $target;
            }
        }

        return $choices;
    }

    private function call(?Expr $expr): ?Target
    {
        if (! $expr instanceof Expr\FuncCall || ! $expr->name instanceof Name || $expr->isFirstClassCallable()) {
            return new Target(Target::DYNAMIC);
        }
        $args = array_map(static fn ($arg) => $arg->value, $expr->getArgs());
        $first = $args[0] ?? null;
        $params = isset($args[1]) ? (new Standard)->prettyPrintExpr($args[1]) : null;

        return match (strtolower($expr->name->toString())) {
            'route', 'to_route' => Expressions::string($first) === null
                ? new Target(Target::DYNAMIC)
                : new Target(Target::NAME, Expressions::string($first), $params),
            'url', 'secure_url' => Expressions::string($first) === null || isset($args[1])
                ? new Target(Target::DYNAMIC)
                : $this->literal(Expressions::string($first) === '' ? '/' : Expressions::string($first)),
            'action' => $this->action($first, $params),
            'asset', 'secure_asset', 'mix' => null,
            default => $this->helpers?->target($expr->name->getLast(), $args) ?? new Target(Target::DYNAMIC),
        };
    }

    /** Blade has no `use` statements, so only a namespaced class says which one is meant. */
    private function action(?Expr $expr, ?string $params): Target
    {
        $class = $method = null;
        if ($expr instanceof Expr\Array_ && count($expr->items) === 2) {
            $class = Expressions::className($expr->items[0]->value);
            $method = Expressions::string($expr->items[1]->value);
        } elseif (Expressions::className($expr) !== null) {
            [$class, $method] = [Expressions::className($expr), '__invoke'];
        } elseif (Expressions::string($expr) !== null) {
            [$class, $method] = array_pad(explode('@', ltrim(Expressions::string($expr), '\\'), 2), 2, '__invoke');
        }

        return $class !== null && $method !== null && str_contains($class, '\\')
            ? new Target(Target::ACTION, "{$class}@{$method}", $params)
            : new Target(Target::DYNAMIC);
    }
}
