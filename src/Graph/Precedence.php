<?php

namespace AbdullahDheir\Mapit\Graph;

/**
 * Extractor precedence used when merging (docs/graph-schema.md section 10):
 * Route > Controller > Model > Migration > FormRequest > Blade > Policy > Event,
 * then every other extractor alphabetically.
 */
final class Precedence
{
    private const ORDER = ['Route', 'Controller', 'Model', 'Migration', 'FormRequest', 'Blade', 'Policy', 'Event'];

    /** Negative when $a outranks $b. */
    public static function compare(string $a, string $b): int
    {
        $short = static fn (string $name): string => preg_replace('/Extractor$/', '', $name) ?? $name;
        $rank = static fn (string $name): int => ($i = array_search($name, self::ORDER, true)) === false
            ? count(self::ORDER)
            : $i;

        $a = $short($a);
        $b = $short($b);

        return $rank($a) <=> $rank($b) ?: strcmp($a, $b);
    }

    /**
     * Compares the best-ranked extractor found in each evidence list.
     * Negative when the first list outranks the second.
     *
     * @param  list<Evidence>  $a
     * @param  list<Evidence>  $b
     */
    public static function compareEvidence(array $a, array $b): int
    {
        return self::compare(self::best($a), self::best($b));
    }

    /** @param  list<Evidence>  $evidence */
    private static function best(array $evidence): string
    {
        $names = array_map(fn (Evidence $e) => $e->extractor, $evidence);
        usort($names, self::compare(...));

        return $names[0];
    }
}
