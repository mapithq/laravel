<?php

namespace AbdullahDheir\Mapit\Resolve;

use AbdullahDheir\Mapit\Support\ProjectFiles;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use Throwable;

/**
 * The alias maps an app keeps for its client: a literal array in `app/` of short names to
 * route names (`'company.dashboard' => 'web.company.dashboard'`), which a front end helper
 * fills in. Nothing is run. An array counts as a map only when it has several entries and
 * nearly every value is the name of a route that exists, so a list of labels is never one.
 */
final class RouteAliases
{
    private const MIN_ENTRIES = 3;

    private const MIN_SHARE = 0.8;

    /**
     * @param  list<string>  $routeNames  the names of the routes the scan found
     * @return array<string, array{target: string, file: string, line: int}> alias => route name, and where it is said
     */
    public static function find(ProjectFiles $files, array $routeNames): array
    {
        $known = array_flip($routeNames);
        $found = [];
        if ($known === []) {
            return $found;
        }

        foreach ($files->app() as $file) {
            // Cheap text check first: parse only a file that has `'key' => 'known.route'` somewhere.
            if (! self::mentionsRoute($files->read($file), $known)) {
                continue;
            }
            try {
                $arrays = (new NodeFinder)->findInstanceOf($files->stmts($file), Array_::class);
            } catch (Throwable) {
                continue;
            }
            foreach ($arrays as $array) {
                foreach (self::entries($array, $known) as $alias => $entry) {
                    $found += [$alias => ['target' => $entry['target'], 'file' => $file, 'line' => $entry['line']]];
                }
            }
        }

        return $found;
    }

    /** @param  array<string, int>  $known */
    private static function mentionsRoute(string $source, array $known): bool
    {
        if (preg_match_all('/=>\s*[\'"]([^\'"]+)[\'"]/', $source, $values) < self::MIN_ENTRIES) {
            return false;
        }

        return count(array_filter($values[1], static fn (string $value): bool => isset($known[$value]))) >= self::MIN_ENTRIES;
    }

    /**
     * @param  array<string, int>  $known
     * @return array<string, array{target: string, line: int}>
     */
    private static function entries(Array_ $array, array $known): array
    {
        $entries = [];
        $total = 0;
        foreach ($array->items as $item) {
            if ($item->key instanceof String_ && $item->value instanceof String_) {
                $total++;
                $entries[$item->key->value] = ['target' => $item->value->value, 'line' => $item->getStartLine()];
            } else {
                return []; // a mixed array is not a plain table of names
            }
        }
        if ($total < self::MIN_ENTRIES) {
            return [];
        }
        $routes = array_filter($entries, static fn (array $entry): bool => isset($known[$entry['target']]));

        return count($routes) / $total >= self::MIN_SHARE ? $routes : [];
    }
}
