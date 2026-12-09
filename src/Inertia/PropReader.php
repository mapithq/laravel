<?php

namespace AbdullahDheir\Mapit\Inertia;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;

/**
 * The props a page is rendered with, as far as the call says so: the literal keys of an
 * array and, per key, how Inertia loads it (`Inertia::defer(...)`, `optional`, `lazy`,
 * `always`, `merge`). Values are never read. A shape that is not a plain keyed array
 * (a variable, a spread, a key built at run time) makes the list `complete: false`.
 */
final class PropReader
{
    public const FACADE = 'Inertia\\Inertia';

    /** Inertia method (lower case) => the flag recorded for it. */
    private const FLAGS = [
        'defer' => 'deferred',
        'optional' => 'optional',
        'lazy' => 'lazy',
        'always' => 'always',
        'merge' => 'merge',
        'deepmerge' => 'deep_merge',
        'scroll' => 'scroll',
    ];

    /**
     * @param  Expr|Arg|null  $argument  the props argument; null when the call has none
     * @return array{props: list<string>, flags: array<string, list<string>>, complete: bool}
     */
    public static function read(Expr|Arg|null $argument): array
    {
        $expr = $argument instanceof Arg ? $argument->value : $argument;
        if ($expr === null) {
            return ['props' => [], 'flags' => [], 'complete' => true];
        }
        if (! $expr instanceof Expr\Array_) {
            return ['props' => [], 'flags' => [], 'complete' => false];
        }

        $props = [];
        $flags = [];
        $complete = true;
        foreach ($expr->items as $item) {
            if ($item->unpack || ! $item->key instanceof String_) {
                $complete = false;

                continue;
            }
            $key = $item->key->value;
            $props[$key] = true;
            if (($own = self::flags($item->value)) !== []) {
                $flags[$key] = $own;
            }
        }

        $props = array_keys($props);
        sort($props, SORT_STRING);
        ksort($flags, SORT_STRING);

        return ['props' => $props, 'flags' => $flags, 'complete' => $complete];
    }

    /**
     * Edge meta for a `renders` edge: how the page was named and what it is given.
     *
     * @param  array{props: list<string>, flags: array<string, list<string>>, complete: bool}  $read
     * @return array<string, mixed>
     */
    public static function meta(string $via, array $read, bool $complete = true): array
    {
        return array_filter([
            'via' => $via,
            'props' => $read['props'],
            'prop_flags' => $read['flags'],
            'props_complete' => $read['complete'] && $complete,
        ], static fn ($value): bool => $value !== []);
    }

    /**
     * A prop list known only by its keys, as the router keeps the props of `Route::inertia()`.
     *
     * @param  array<array-key, mixed>  $props
     * @return array{props: list<string>, flags: array<string, list<string>>, complete: bool}
     */
    public static function fromArray(array $props): array
    {
        $keys = array_values(array_filter(array_keys($props), 'is_string'));
        sort($keys, SORT_STRING);

        return ['props' => $keys, 'flags' => [], 'complete' => count($keys) === count($props)];
    }

    /**
     * `Inertia::defer(fn)->merge()` is deferred and merged. Anything else is a plain prop.
     *
     * @return list<string>
     */
    private static function flags(Expr $value): array
    {
        $chain = [];
        while ($value instanceof Expr\MethodCall) {
            if ($value->name instanceof Identifier) {
                array_unshift($chain, strtolower($value->name->toString()));
            }
            $value = $value->var;
        }
        if (! $value instanceof Expr\StaticCall || ! $value->class instanceof Name || ! $value->name instanceof Identifier
            || strcasecmp(ltrim($value->class->toString(), '\\'), self::FACADE) !== 0) {
            return [];
        }

        $found = [];
        foreach ([strtolower($value->name->toString()), ...$chain] as $method) {
            if (isset(self::FLAGS[$method]) && ! in_array(self::FLAGS[$method], $found, true)) {
                $found[] = self::FLAGS[$method];
            }
        }

        return $found;
    }
}
