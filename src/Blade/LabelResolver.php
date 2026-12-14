<?php

namespace Mapit\Blade;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Ternary;

/**
 * The text a person would use to name an element.
 *
 * A translation call in the text (`{{ __('k') }}`, `{!! trans('k', [...]) !!}`, `@lang('k')`, `@choice('k', 3)`,
 * `Lang::get('k')`) is read with php-parser, so escaped and nested quotes and extra arguments are not a problem.
 * When the whole visible text is one such call, the label is its key and carries `label_call` (and the
 * other `label_*` meta): `Resolve\LabelTranslator` gives it the text from the language files later. When
 * the whole text is a ternary of two calls, the label is both keys. Anything else keeps the code as written.
 */
final class LabelResolver
{
    /** Stands in for a call while the markup around it is cleaned. */
    private const MARK = "\x01";

    /** @var array<string, TranslationCall|list<TranslationCall>|null> */
    private array $parsed = [];

    /** Visible text of the markup between an opening and a closing tag. */
    public function text(string $inner): Label
    {
        /** @var list<array{0: TranslationCall|list<TranslationCall>, 1: string}> $found */
        $found = [];
        $marked = $this->mark(str_replace(self::MARK, '', (string) preg_replace('/\{\{--.*?--\}\}/s', '', $inner)), $found);

        // Tags, minding `>` inside quoted attribute values.
        $text = preg_replace('/<\/?[A-Za-z](?:[^<>"\']|"[^"]*"|\'[^\']*\')*>/s', ' ', $marked);
        $text = preg_replace('/(?<!\w)@[A-Za-z]\w*(\s*\((?:[^()]|(?1))*\))?/', ' ', $text);
        $text = trim(preg_replace('/\s+/', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5)));

        if (preg_match('/^'.self::MARK.'(\d+)'.self::MARK.'$/', $text, $m) === 1) {
            return $this->label($found[(int) $m[1]][0]);
        }

        return new Label((string) preg_replace_callback(
            '/'.self::MARK.'(\d+)'.self::MARK.'/',
            // Among other text a call gives its key and a ternary stays code, as before.
            static fn (array $m): string => is_array($found[(int) $m[1]][0]) ? $found[(int) $m[1]][1] : $found[(int) $m[1]][0]->key,
            $text,
        ));
    }

    /**
     * @param  array<string, string>  $attributes
     * @param  list<string>  $order  attribute names to try
     */
    public function attribute(array $attributes, array $order = ['aria-label', 'title', 'value', 'placeholder', 'alt', 'name']): ?Label
    {
        foreach ($order as $name) {
            $value = $this->text($attributes[$name] ?? '');
            if (! $value->isEmpty()) {
                return $value;
            }
            // `:title="__('Edit')"`
            $bound = isset($attributes[":{$name}"]) ? $this->fromCode($attributes[":{$name}"]) : null;
            if ($bound !== null) {
                return $this->label($bound);
            }
        }

        return null;
    }

    /**
     * Replaces each translation call in the source with a mark and remembers it.
     *
     * @param  list<array{0: TranslationCall|list<TranslationCall>, 1: string}>  $found
     */
    private function mark(string $source, array &$found): string
    {
        $out = '';
        $at = 0;
        while (preg_match('/\{\{|\{!!|(?<!\w)@(lang|choice)\s*\(/', $source, $m, PREG_OFFSET_CAPTURE, $at) === 1) {
            [$opener, $start] = $m[0];
            $open = $start + strlen($opener);
            $closer = match (true) {
                $opener === '{{' => '}}',
                $opener === '{!!' => '!!}',
                default => ')',
            };
            $close = $this->closing($source, $open, $closer);
            $call = null;
            // `@{{ }}`, `@{!! !!}` and `@@lang(...)` are Blade's escapes: the text is printed as it is.
            if ($close !== null && ! ($start > 0 && $source[$start - 1] === '@')) {
                $code = substr($source, $open, $close - $open);
                $call = isset($m[1]) ? $this->fromDirective($m[1][0], $code) : $this->fromCode($code);
                // Only `{{ }}` escapes what it prints; the other forms print the translation's HTML.
                $call = $opener === '{{' || $call === null ? $call : $this->unescaped($call);
            }
            if ($call === null) {
                $out .= substr($source, $at, $open - $at);
                $at = $open;

                continue;
            }
            $end = $close + strlen($closer);
            $found[] = [$call, substr($source, $start, $end - $start)];
            $out .= substr($source, $at, $start - $at).self::MARK.(count($found) - 1).self::MARK;
            $at = $end;
        }

        return $out.substr($source, $at);
    }

    /**
     * Where `$terminator` ends the code that starts at `$from`, minding quotes and, for `)`, nesting.
     * An opener that is never closed reads to the end of the text, so a text of n characters with many such
     * openers costs up to n squared steps; the text of one element is short, and a `{{` with no `}}` is not valid Blade.
     */
    private function closing(string $source, int $from, string $terminator): ?int
    {
        $depth = 0;
        $quote = null;
        for ($i = $from, $length = strlen($source); $i < $length; $i++) {
            $char = $source[$i];
            if ($quote !== null) {
                if ($char === '\\') {
                    $i++;
                } elseif ($char === $quote) {
                    $quote = null;
                }

                continue;
            }
            if ($char === '"' || $char === "'") {
                $quote = $char;
            } elseif ($terminator === ')' && $char === '(') {
                $depth++;
            } elseif ($terminator === ')' && $char === ')' && $depth > 0) {
                $depth--;
            } elseif (substr($source, $i, strlen($terminator)) === $terminator && $depth === 0) {
                return $i;
            }
        }

        return null;
    }

    /** @return TranslationCall|list<TranslationCall>|null */
    private function fromDirective(string $directive, string $arguments): TranslationCall|array|null
    {
        return $this->parsed["@{$directive}({$arguments})"] ??= TranslationCall::fromDirective($directive, Expressions::arguments($arguments));
    }

    /**
     * @param  TranslationCall|list<TranslationCall>  $call
     * @return TranslationCall|list<TranslationCall>
     */
    private function unescaped(TranslationCall|array $call): TranslationCall|array
    {
        return is_array($call) ? array_map(static fn (TranslationCall $c): TranslationCall => $c->unescaped(), $call) : $call->unescaped();
    }

    /** @return TranslationCall|list<TranslationCall>|null one call, or the two calls of a ternary */
    private function fromCode(string $code): TranslationCall|array|null
    {
        return array_key_exists($code, $this->parsed)
            ? $this->parsed[$code]
            : $this->parsed[$code] = $this->fromExpr(Expressions::expression($code));
    }

    /** @return TranslationCall|list<TranslationCall>|null */
    private function fromExpr(?Expr $expr): TranslationCall|array|null
    {
        if ($expr instanceof Ternary && $expr->if !== null) {
            $branches = [TranslationCall::fromExpr($expr->if), TranslationCall::fromExpr($expr->else)];
            // A plural form needs its count, which a label of two branches cannot show.
            $usable = ! in_array(null, $branches, true) && ! $branches[0]->plural && ! $branches[1]->plural;

            return $usable ? $branches : null;
        }

        return $expr === null ? null : TranslationCall::fromExpr($expr);
    }

    /** @param  TranslationCall|list<TranslationCall>  $call */
    private function label(TranslationCall|array $call): Label
    {
        if (! is_array($call)) {
            return new Label($call->key, $call->meta());
        }

        $keys = array_map(static fn (TranslationCall $c): string => $c->key, $call);

        // `label_call` is the first branch's.
        return new Label(implode(' / ', $keys), array_filter([
            'label_call' => $call[0]->call,
            'label_html' => $call[0]->html ?: null,
            'label_variants' => true,
            'label_keys' => $keys,
        ]));
    }
}
