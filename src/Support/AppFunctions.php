<?php

namespace Mapit\Support;

use InvalidArgumentException;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;

/**
 * The global functions an app declares in the files its `composer.json` autoloads
 * (`autoload.files`, `autoload-dev.files`). Those are the helpers an app writes around
 * `view()` and `route()` (docs/decisions/0037). Nothing is run: the files are only parsed.
 *
 * A function declared twice is unknown, because which one runs cannot be told.
 */
final class AppFunctions
{
    /** @var array<string, array{name: string, file: string, node: Stmt\Function_}|false> lowercase name => declaration */
    private array $functions = [];

    public static function of(ProjectFiles $files): self
    {
        $self = new self;
        $composer = @file_get_contents($files->path('composer.json'));
        $data = $composer === false ? null : json_decode($composer, true);

        foreach (['autoload', 'autoload-dev'] as $section) {
            foreach ((array) ($data[$section]['files'] ?? []) as $file) {
                $file = is_string($file) ? preg_replace('#^(\./)+#', '', str_replace('\\', '/', $file)) : '';
                if ($file === '' || str_starts_with($file, 'vendor/') || ! str_ends_with($file, '.php')) {
                    continue;
                }
                try {
                    if (! is_file($files->path($file))) {
                        continue;
                    }
                    $self->collect($files->stmts($file), $file);
                } catch (InvalidArgumentException) {
                    continue; // a path outside the app
                }
            }
        }

        return $self;
    }

    /** @return array{name: string, file: string, node: Stmt\Function_}|null */
    public function find(string $name): ?array
    {
        return ($this->functions[strtolower($name)] ?? false) ?: null;
    }

    /**
     * The string a function with no parameters returns, when its whole body is `return '<literal>';`,
     * or `return config('key', '<literal>');` / `return env('KEY', '<literal>');` (the default is the value).
     */
    public function constant(string $name): ?string
    {
        $function = $this->find($name);
        if ($function === null || $function['node']->params !== []) {
            return null;
        }
        $stmts = array_values(array_filter($function['node']->stmts, static fn ($s): bool => ! $s instanceof Stmt\Nop));
        $return = $stmts[0] ?? null;

        return $return instanceof Stmt\Return_ && $return->expr !== null ? self::literalOrDefault($return->expr) : null;
    }

    /** `'x'`, or the literal default of `config('k', 'x')` / `env('K', 'x')`. */
    public static function literalOrDefault(Expr $expr): ?string
    {
        if ($expr instanceof String_) {
            return $expr->value;
        }
        if ($expr instanceof Expr\FuncCall && $expr->name instanceof Name && in_array(strtolower($expr->name->getLast()), ['config', 'env'], true)) {
            [$key, $default] = array_pad($expr->args, 2, null);
            $positional = static fn ($arg): bool => $arg instanceof Arg && ! $arg->unpack && $arg->name === null && $arg->value instanceof String_;

            return $positional($key) && $positional($default) ? $default->value->value : null;
        }

        return null;
    }

    /** @param  array<Stmt>  $stmts */
    private function collect(array $stmts, string $file): void
    {
        foreach ($stmts as $stmt) {
            if ($stmt instanceof Stmt\Function_) {
                $key = strtolower($stmt->name->toString());
                $this->functions[$key] = isset($this->functions[$key]) ? false : ['name' => $stmt->name->toString(), 'file' => $file, 'node' => $stmt];
            } elseif ($stmt instanceof Stmt\Namespace_) {
                $this->collect($stmt->stmts, $file);
            } elseif ($stmt instanceof Stmt\If_) {
                // `if (! function_exists('x')) { function x() {} }`
                $this->collect($stmt->stmts, $file);
                foreach ($stmt->elseifs as $elseif) {
                    $this->collect($elseif->stmts, $file);
                }
                $this->collect($stmt->else?->stmts ?? [], $file);
            }
        }
    }
}
