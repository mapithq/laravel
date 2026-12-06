<?php

namespace AbdullahDheir\Mapit\Graph;

/** Merge helpers shared by Node and Edge (docs/graph-schema.md section 10). */
final class Merge
{
    /**
     * Deep merge. Associative arrays recurse, anything else (scalars and lists)
     * is taken whole from the winner. Keys only the loser has are kept.
     *
     * @param  array<string, mixed>  $winner
     * @param  array<string, mixed>  $loser
     * @return array<string, mixed>
     */
    public static function meta(array $winner, array $loser): array
    {
        foreach ($loser as $key => $value) {
            if (! array_key_exists($key, $winner) || $winner[$key] === []) {
                $winner[$key] = $value;
            } elseif (self::isMap($winner[$key]) && self::isMap($value)) {
                $winner[$key] = self::meta($winner[$key], $value);
            }
        }

        return $winner;
    }

    /**
     * Union, deduplicated on (file, line, extractor), sorted. When two pieces of
     * evidence share a key the one that sorts first (by snippet) is kept.
     *
     * @param  list<Evidence>  $a
     * @param  list<Evidence>  $b
     * @return list<Evidence>
     */
    public static function evidence(array $a, array $b): array
    {
        $all = [...$a, ...$b];
        usort($all, static fn (Evidence $x, Evidence $y) => Evidence::compare($x, $y) ?: strcmp($x->snippet, $y->snippet));

        $unique = [];
        foreach ($all as $evidence) {
            $unique[$evidence->key()] ??= $evidence;
        }

        return array_values($unique);
    }

    private static function isMap(mixed $value): bool
    {
        return is_array($value) && $value !== [] && ! array_is_list($value);
    }
}
