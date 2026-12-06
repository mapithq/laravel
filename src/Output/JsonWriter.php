<?php

namespace AbdullahDheir\Mapit\Output;

use AbdullahDheir\Mapit\Graph\Graph;

/**
 * Writes the graph as deterministic JSON (docs/graph-schema.md section 11):
 * nodes and edges sorted by id, object keys sorted, 2-space indent, unescaped
 * slashes and unicode, trailing newline.
 */
final class JsonWriter
{
    /**
     * @param  array<string, mixed>  $metadata  app_name, laravel_version, ... Graph-derived stats overwrite `stats.nodes` etc.
     */
    public function write(Graph $graph, string $path, array $metadata = []): void
    {
        $this->writeFile($path, $this->encode($graph, $metadata));
    }

    /** @param  array<string, mixed>  $metadata */
    public function encode(Graph $graph, array $metadata = []): string
    {
        if (isset($metadata['extractors'])) {
            sort($metadata['extractors'], SORT_STRING);
        }
        $metadata['stats'] = [...($metadata['stats'] ?? []), ...$graph->stats()];

        $payload = $this->sortKeys([
            'edges' => array_map(fn ($e) => $e->toArray(), $graph->edges()),
            'metadata' => $metadata,
            'nodes' => array_map(fn ($n) => $n->toArray(), $graph->nodes()),
            'schema_version' => Graph::SCHEMA_VERSION,
        ]);

        // Empty maps must encode as `{}`, not `[]`.
        foreach (['nodes', 'edges'] as $collection) {
            foreach ($payload[$collection] as &$item) {
                $item['meta'] = $item['meta'] ?: new \stdClass;
            }
            unset($item);
        }
        foreach (['edges_by_type', 'nodes_by_type'] as $key) {
            $payload['metadata']['stats'][$key] = $payload['metadata']['stats'][$key] ?: new \stdClass;
        }

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        // json_encode indents with 4 spaces; the schema asks for 2. Encoded strings never contain raw newlines.
        $json = preg_replace_callback('/^ +/m', fn (array $m) => str_repeat(' ', intdiv(strlen($m[0]), 2)), $json);

        return $json."\n";
    }

    /**
     * Sorts associative arrays by key, recursively. Lists keep their order
     * (e.g. `meta.position`, evidence), only their items are visited.
     */
    private function sortKeys(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $value = array_map($this->sortKeys(...), $value);

        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return $value;
    }

    private function writeFile(string $path, string $contents): void
    {
        $dir = dirname($path);
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new \RuntimeException("Cannot create directory {$dir}.");
        }

        // Write next to the target, then rename: readers never see a half-written file.
        $tmp = $dir.'/.'.basename($path).'.'.bin2hex(random_bytes(4)).'.tmp';
        if (file_put_contents($tmp, $contents) === false || ! rename($tmp, $path)) {
            @unlink($tmp);
            throw new \RuntimeException("Cannot write {$path}.");
        }
    }
}
