<?php

namespace AbdullahDheir\Mapit\Blade;

/**
 * One pass over a view: tags with their attributes, and directives with their
 * balanced argument list. Echoes are skipped, so `<` or `@` inside PHP is not markup.
 */
final class BladeTokenizer
{
    private string $code = '';

    private int $length = 0;

    /** @return list<Token> in document order */
    public function tokenize(string $code): array
    {
        $this->code = $code;
        $this->length = strlen($code);
        $tokens = [];

        for ($at = 0; $at < $this->length;) {
            $at += strcspn($code, '<@{', $at);
            if ($at >= $this->length) {
                break;
            }
            $token = match ($code[$at]) {
                '<' => $this->tag($at),
                '@' => $this->directive($at),
                default => null,
            };
            if ($token !== null) {
                $tokens[] = $token;
                $at = $token->end;
            } else {
                $at = $this->echoEnd($at) ?? $at + 1;
            }
        }

        return $tokens;
    }

    private function tag(int $at): ?Token
    {
        if (! preg_match('/\G<(\/?)([A-Za-z][\w.:-]*)/', $this->code, $m, 0, $at)) {
            return null;
        }
        [$opening, $slash, $name] = $m;
        $cursor = $at + strlen($opening);

        if ($slash === '/') {
            $close = strpos($this->code, '>', $cursor);

            return new Token(Token::CLOSE, $name, $at, $close === false ? $this->length : $close + 1);
        }

        $attributes = [];
        while ($cursor < $this->length) {
            $cursor += strspn($this->code, " \t\r\n", $cursor);
            $char = $this->code[$cursor] ?? '>';
            if ($char === '>') {
                return new Token(Token::OPEN, $name, $at, min($cursor + 1, $this->length), $attributes);
            }
            if (substr($this->code, $cursor, 2) === '/>') {
                return new Token(Token::OPEN, $name, $at, $cursor + 2, $attributes, selfClosing: true);
            }
            if (($end = $this->echoEnd($cursor)) !== null) {
                $cursor = $end;

                continue;
            }
            // `@class([...])`, `@disabled($x)`: not an attribute with a value.
            if (preg_match('/\G@\w+\s*(?=\()/', $this->code, $m, 0, $cursor)) {
                $cursor = $this->parenEnd($cursor + strlen($m[0]));

                continue;
            }
            if (! preg_match('/\G[^\s=\/>"\']+/', $this->code, $m, 0, $cursor)) {
                $cursor++;

                continue;
            }
            $attribute = $m[0];
            $cursor += strlen($attribute);
            $value = '';
            if (preg_match('/\G\s*=\s*/', $this->code, $m, 0, $cursor)) {
                $cursor += strlen($m[0]);
                [$value, $cursor] = $this->value($cursor);
            }
            $attributes[$attribute] = $value;
        }

        return null;
    }

    /** @return array{string, int} the attribute value and the position after it */
    private function value(int $at): array
    {
        $quote = $this->code[$at] ?? '';
        if ($quote !== '"' && $quote !== "'") {
            preg_match('/\G[^\s>]*/', $this->code, $m, 0, $at);

            return [$m[0], $at + strlen($m[0])];
        }

        for ($cursor = $at + 1; $cursor < $this->length;) {
            if ($this->code[$cursor] === $quote) {
                return [substr($this->code, $at + 1, $cursor - $at - 1), $cursor + 1];
            }
            // `href="{{ route("home") }}"`: quotes inside an echo do not end the value.
            $cursor = $this->echoEnd($cursor) ?? $cursor + 1;
        }

        return [substr($this->code, $at + 1), $this->length];
    }

    private function directive(int $at): ?Token
    {
        // Not an e-mail address, and not the `{{` escape `@{{`.
        if ($at > 0 && preg_match('/\w/', $this->code[$at - 1])) {
            return null;
        }
        if (! preg_match('/\G@([A-Za-z]\w*)/', $this->code, $m, 0, $at)) {
            return null;
        }
        $end = $at + strlen($m[0]);
        $arguments = null;
        if (preg_match('/\G[ \t]*\(/', $this->code, $open, 0, $end)) {
            $start = $end + strlen($open[0]) - 1;
            $end = $this->parenEnd($start);
            $arguments = substr($this->code, $start + 1, max(0, $end - $start - 2));
        }

        return new Token(Token::DIRECTIVE, $m[1], $at, $end, arguments: $arguments);
    }

    /** The position after the `)` that closes the `(` at `$at`, skipping strings. */
    private function parenEnd(int $at): int
    {
        $depth = 0;
        $quote = null;
        for (; $at < $this->length; $at++) {
            $char = $this->code[$at];
            if ($quote !== null) {
                if ($char === '\\') {
                    $at++;
                } elseif ($char === $quote) {
                    $quote = null;
                }
            } elseif ($char === '"' || $char === "'") {
                $quote = $char;
            } elseif ($char === '(') {
                $depth++;
            } elseif ($char === ')' && --$depth === 0) {
                return $at + 1;
            }
        }

        return $this->length;
    }

    private function echoEnd(int $at): ?int
    {
        foreach (['{{' => '}}', '{!!' => '!!}'] as $open => $close) {
            if (substr($this->code, $at, strlen($open)) === $open) {
                $end = strpos($this->code, $close, $at + strlen($open));

                return $end === false ? null : $end + strlen($close);
            }
        }

        return null;
    }
}
