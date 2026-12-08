<?php

namespace AbdullahDheir\Mapit\Controllers;

use AbdullahDheir\Mapit\Externals\SdkRegistry;
use AbdullahDheir\Mapit\Graph\Confidence;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;

/**
 * Which external API a URL expression points at: a host written in the code, or else
 * the config or env key it is read from. `env()` is never evaluated, only named.
 */
final class ExternalTargets
{
    /**
     * @param  \Closure(Expr): Expr  $value  swaps a variable or property for the string or config call it holds
     * @return array{key: string, label: string, confidence: Confidence, meta: array<string, string>}|null
     */
    public static function resolve(Expr $url, ?Expr $base, \Closure $value): ?array
    {
        $url = $value($url);

        // The leftmost piece of a concatenation or interpolation decides the host.
        $head = $url;
        while ($head instanceof Expr\BinaryOp\Concat) {
            $head = $head->left;
        }
        if ($head instanceof Scalar\InterpolatedString) {
            $head = $head->parts[0];
        }
        $head = $head instanceof Expr ? $value($head) : $head;
        $text = $head instanceof Node\InterpolatedStringPart || $head instanceof Scalar\String_ ? $head->value : null;

        if ($text !== null && preg_match('#^https?://#i', $text)) {
            // In a longer expression the host is complete only when something follows it.
            $whole = $url instanceof Scalar\String_;
            if (! preg_match($whole ? '#^https?://([^/?\#:@{}]+)#i' : '#^https?://([^/?\#:@]+)[/?:]#i', $text, $m)) {
                return null;
            }

            return self::target(strtolower($m[1]), strtolower($m[1]), Confidence::Certain, $whole ? ['url' => $text] : []);
        }

        if ($head instanceof Expr\FuncCall && $head->name instanceof Name && in_array($head->name->getLast(), ['config', 'env'], true)) {
            $argument = $head->getArgs()[0]->value ?? null;

            return $argument instanceof Scalar\String_ ? self::fromKey($head->name->getLast(), $argument->value) : null;
        }

        // A relative path goes to the base URL. An unknown value may be absolute, so it does not.
        if ($text === null || $base === null) {
            return null;
        }
        $target = self::resolve($base, null, $value);
        if ($target !== null && isset($target['meta']['url'])) {
            if ($url instanceof Scalar\String_) {
                $target['meta']['url'] = rtrim($target['meta']['url'], '/').'/'.ltrim($url->value, '/');
            } else {
                unset($target['meta']['url']);
            }
        }

        return $target;
    }

    private static function fromKey(string $function, string $key): array
    {
        if ($function === 'env') {
            return self::target("env:{$key}", "env:{$key}", Confidence::Inferred, []);
        }
        $parts = explode('.', $key);
        if ($parts[0] === 'services' && isset($parts[1])) {
            return self::target("service:{$parts[1]}", SdkRegistry::label($parts[1]), Confidence::Inferred, ['config_key' => $key]);
        }

        return self::target("config:{$key}", "config:{$key}", Confidence::Inferred, ['config_key' => $key]);
    }

    private static function target(string $key, string $label, Confidence $confidence, array $meta): array
    {
        return compact('key', 'label', 'confidence', 'meta');
    }
}
