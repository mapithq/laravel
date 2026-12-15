<?php

namespace Mapit\Doctor\Checks;

use Mapit\Doctor\GraphIndex;
use Mapit\Doctor\Problem;
use Mapit\Doctor\Severity;
use Mapit\Graph\EdgeType;
use Mapit\Graph\Node;
use Mapit\Graph\NodeType;

/**
 * A link, form or button whose `route('name')` names no route: Laravel throws
 * `RouteNotFoundException` when the page renders. Names built at run time are
 * left to the unresolved check, since they cannot be read.
 */
final class BrokenLinks implements Check
{
    public const CODE = 'broken_link';

    public function run(GraphIndex $index): iterable
    {
        $names = null;
        foreach ($index->nodes(NodeType::UiElement) as $element) {
            foreach ($index->outgoing($element->id, EdgeType::NavigatesTo, EdgeType::SubmitsTo) as $edge) {
                // A wrapper that checks `Route::has()` gives an empty link for a missing route: the page renders.
                // An unguarded one calls `route()`, which throws, so its missing route is a broken link.
                if (($edge->meta['guarded'] ?? false) === true) {
                    continue;
                }
                $target = $index->graph->node($edge->to);
                $name = $target?->meta['name'] ?? null;
                if ($target === null || ($target->meta['unresolved'] ?? false) !== true || ! is_string($name) || self::isDynamic($name)) {
                    continue;
                }
                $names ??= $this->routeNames($index);
                $verb = $edge->type === EdgeType::NavigatesTo ? 'points to' : 'submits to';
                $at = $edge->evidence[0];

                yield new Problem(
                    self::CODE, Severity::High,
                    "\"{$element->label}\" {$verb} route('{$name}'), which does not exist: the page fails to render.",
                    $element->file ?? $at->file, $element->line ?? $at->line,
                    $this->fix($name, $names),
                    $element->id,
                );
            }

            yield from $this->deadWrapperName($element);
        }
    }

    /**
     * A wrapper call whose strip step leaves a space in the name (ADR 0037): no route has such a name, so an unguarded
     * wrapper throws and a guarded one prints an empty link. The reader draws no edge for it, so it is read off the element.
     *
     * @return iterable<Problem>
     */
    private function deadWrapperName(Node $element): iterable
    {
        $name = $element->meta['target_name'] ?? null;
        if (($element->meta['target_reason'] ?? null) !== 'strip_leaves_space' || ! is_string($name)) {
            return;
        }
        $call = is_string($element->meta['target_call'] ?? null) ? $element->meta['target_call'] : 'the wrapper';
        $wrapper = strstr($call, '(', true) ?: $call;
        $guarded = ($element->meta['target_guarded'] ?? false) === true;
        $at = $element->meta['target_wrapper_at'] ?? null;

        // `panel. orders.show`: what follows the space is the name the page meant.
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $meant = end($parts) ?: $name;
        $where = is_string($at) ? " ({$at})" : '';
        $verb = preg_match('/:(form|button):[A-Za-z]*:\?(~\d+)?$/', $element->id) === 1 ? 'submits to' : 'points to';

        yield new Problem(
            self::CODE, $guarded ? Severity::Medium : Severity::High,
            "\"{$element->label}\" {$verb} {$call}, which builds the route name \"{$name}\": no route can have a space, so "
                .($guarded ? 'the link is empty.' : 'the page fails to render.'),
            $element->file, $element->line,
            "Call {$wrapper}('{$meant}') without the prefix, or fix the str_replace in {$wrapper}{$where}.",
            $element->id,
        );
    }

    /** The resolver's own words for a name it could not read: `route($name)`, `route(`x.${id}`)`. */
    public static function isDynamic(string $name): bool
    {
        return $name === 'route' || $name === '' || strpbrk($name, '${}') !== false;
    }

    /** @return list<string> */
    private function routeNames(GraphIndex $index): array
    {
        $names = [];
        foreach ($index->nodes(NodeType::Route) as $route) {
            $name = $route->meta['name'] ?? null;
            if (is_string($name) && ($route->meta['unresolved'] ?? false) !== true) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /** @param  list<string>  $names */
    private function fix(string $name, array $names): string
    {
        $close = array_filter($names, static fn (string $n): bool => levenshtein($n, $name) <= max(2, intdiv(strlen($name), 5)));
        usort($close, static fn (string $a, string $b): int => levenshtein($a, $name) <=> levenshtein($b, $name) ?: strcmp($a, $b));
        $close = array_slice($close, 0, 3);

        return $close === []
            ? "Define a route named '{$name}' (->name('{$name}')), or point the element at an existing route."
            : "Did you mean '".implode("', '", $close)."'? Otherwise define a route named '{$name}'.";
    }
}
