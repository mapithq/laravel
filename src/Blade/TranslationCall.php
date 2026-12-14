<?php

namespace Mapit\Blade;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;

/**
 * A call to one of Laravel's translators with a string literal as the key: `__`, `trans`, `trans_choice`,
 * `Lang::get`, `Lang::choice`, and the directives `@lang` and `@choice`. Only the key, the names of the
 * parameters and a literal count are read; a parameter's value is never kept.
 */
final readonly class TranslationCall
{
    /** @param  list<string>  $params  the names of the replacements, as written */
    public function __construct(
        public string $key,
        public string $call,
        public array $params = [],
        public bool $plural = false,
        public ?int $count = null,
        public bool $html = false,
    ) {}

    /** The same call echoed without escaping (`{!! !!}`, `@lang`, `@choice`): its text is HTML. */
    public function unescaped(): self
    {
        return new self($this->key, $this->call, $this->params, $this->plural, $this->count, true);
    }

    /** The call an expression is, or null for anything else (a variable key, a concatenation, another function). */
    public static function fromExpr(Expr $expr): ?self
    {
        if ($expr instanceof FuncCall && $expr->name instanceof Name) {
            $name = strtolower(ltrim($expr->name->toString(), '\\'));

            return in_array($name, ['__', 'trans', 'trans_choice'], true) ? self::fromArguments($name, $expr->getArgs()) : null;
        }
        if ($expr instanceof StaticCall && $expr->class instanceof Name && $expr->name instanceof Identifier
            && strtolower($expr->class->getLast()) === 'lang'
            && in_array($expr->name->toLowerString(), ['get', 'choice'], true)) {
            return self::fromArguments('Lang::'.$expr->name->toLowerString(), $expr->getArgs());
        }

        return null;
    }

    /** @param  list<Expr>  $arguments  the arguments of `@lang(...)` or `@choice(...)` */
    public static function fromDirective(string $directive, array $arguments): ?self
    {
        $args = array_map(static fn (Expr $value): Arg => new Arg($value), $arguments);

        return self::fromArguments('@'.strtolower($directive), $args);
    }

    /** @param  list<Arg>  $args */
    private static function fromArguments(string $call, array $args): ?self
    {
        $plural = in_array($call, ['trans_choice', 'Lang::choice', '@choice'], true);
        $key = $args[0] ?? null;
        if (! $key instanceof Arg || $key->unpack || ($key->name !== null && $key->name->toString() !== 'key') || ! $key->value instanceof String_ || $key->value->value === '') {
            return null;
        }
        $count = $plural && ($args[1] ?? null) instanceof Arg && $args[1]->value instanceof Int_ ? $args[1]->value->value : null;
        $replace = $args[$plural ? 2 : 1] ?? null;

        return new self($key->value->value, $call, self::names($replace?->value), $plural, $count);
    }

    /** @return list<string> */
    private static function names(?Expr $replace): array
    {
        $names = [];
        foreach ($replace instanceof Array_ ? $replace->items : [] as $item) {
            if ($item->key instanceof String_ && ! in_array($item->key->value, $names, true)) {
                $names[] = $item->key->value;
            }
        }

        return $names;
    }

    /** @return array<string, mixed> */
    public function meta(): array
    {
        return array_filter([
            'label_call' => $this->call,
            'label_params' => $this->params,
            'label_plural' => $this->plural ?: null,
            'label_count' => $this->count,
            'label_html' => $this->html ?: null,
        ], static fn ($v): bool => $v !== null && $v !== []);
    }
}
