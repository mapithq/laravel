<?php

namespace AbdullahDheir\Mapit\Tests\Support;

use AbdullahDheir\Mapit\Graph\Graph;

/**
 * Reads the tables of a fixture's EXPECTED.md (the hand-written ground truth) and
 * diffs them against a scanned graph. Sections are found by their `### \`type\``
 * heading; cells have their backticks stripped; `\|` inside a cell is kept.
 */
final class ExpectedGraph
{
    /** @var array<string, list<list<string>>> */
    private array $sections = [];

    public function __construct(string $markdown)
    {
        $current = null;
        foreach (preg_split('/\R/', $markdown) as $line) {
            if (preg_match('/^###? `(\w+)`/', $line, $m) || preg_match('/^### `(\w+)`/', $line, $m)) {
                $current = $m[1];
                $this->sections[$current] ??= [];

                continue;
            }
            if (str_starts_with($line, '#')) {
                $current = null;

                continue;
            }
            if ($current === null || ! str_starts_with($line, '|')) {
                continue;
            }
            $cells = array_map(
                static fn (string $c): string => trim(str_replace('`', '', str_replace('\|', "\0", $c))),
                preg_split('/(?<!\\\\)\|/', trim($line, '| ')),
            );
            $cells = array_map(static fn (string $c): string => str_replace("\0", '|', $c), $cells);
            if (($cells[0] ?? '') === '' || str_starts_with($cells[0], '---') || in_array($cells[0], ['id', 'from', 'name'], true)) {
                continue;
            }
            $this->sections[$current][] = $cells;
        }
    }

    public static function fromFile(string $path): self
    {
        return new self(file_get_contents($path));
    }

    /** @return list<list<string>> */
    public function rows(string $type): array
    {
        return $this->sections[$type] ?? [];
    }

    /** @return list<string> node ids of a node section */
    public function nodeIds(string $type): array
    {
        return $this->sorted(array_map(static fn (array $r): string => $r[0], $this->rows($type)));
    }

    /** @return list<string> `from|type|to` for an edge section whose rows start with from, to */
    public function edgeIds(string $type): array
    {
        return $this->sorted(array_map(static fn (array $r): string => "{$r[0]}|{$type}|{$r[1]}", $this->rows($type)));
    }

    /**
     * Compares each row's last cell (`file:line`, or `—` for "no definition") with the node's location.
     *
     * @return string missing/wrong report, empty when every row matches
     */
    public function locationReport(Graph $graph, string $type): string
    {
        $report = '';
        foreach ($this->rows($type) as $row) {
            $want = $row[count($row) - 1];
            $node = $graph->node($row[0]);
            $got = $node === null ? 'missing node' : ($node->file === null ? '—' : "{$node->file}:{$node->line}");
            if ($got !== $want) {
                $report .= "  {$row[0]}: expected {$want}, got {$got}\n";
            }
        }

        return $report === '' ? '' : "{$type} locations:\n{$report}";
    }

    /** @return list<string> */
    public static function actualNodeIds(Graph $graph, string $type): array
    {
        $ids = [];
        foreach ($graph->nodes() as $node) {
            if ($node->type->value === $type) {
                $ids[] = $node->id;
            }
        }

        return self::sortedStatic($ids);
    }

    /** @return list<string> */
    public static function actualEdgeIds(Graph $graph, string $type): array
    {
        $ids = [];
        foreach ($graph->edges() as $edge) {
            if ($edge->type->value === $type) {
                $ids[] = "{$edge->from}|{$type}|{$edge->to}";
            }
        }

        return self::sortedStatic($ids);
    }

    /**
     * Human-readable missing/extra report, empty when both lists match.
     *
     * @param  list<string>  $expected
     * @param  list<string>  $actual
     */
    public static function diff(string $label, array $expected, array $actual): string
    {
        $missing = array_diff($expected, $actual);
        $extra = array_diff($actual, $expected);
        if ($missing === [] && $extra === []) {
            return '';
        }

        return "{$label}:\n".implode('', array_map(fn ($i) => "  missing  {$i}\n", $missing))
            .implode('', array_map(fn ($i) => "  extra    {$i}\n", $extra));
    }

    /** @param  list<string>  $ids @return list<string> */
    private function sorted(array $ids): array
    {
        return self::sortedStatic($ids);
    }

    /** @param  list<string>  $ids @return list<string> */
    private static function sortedStatic(array $ids): array
    {
        sort($ids, SORT_STRING);

        return $ids;
    }
}
