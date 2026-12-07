<?php

namespace AbdullahDheir\Mapit\Commands;

use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Output\JsonWriter;
use AbdullahDheir\Mapit\Scanner;
use Illuminate\Console\Command;

class ScanCommand extends Command
{
    /** @var string */
    protected $signature = 'mapit:scan
        {--json : Print the stats as JSON instead of tables}
        {--output= : Where to write the graph (default: storage/mapit/graph.json)}';

    /** @var string */
    protected $description = 'Statically analyze this Laravel app and build its living map';

    public function handle(Scanner $scanner, JsonWriter $writer): int
    {
        $started = hrtime(true);
        $name = config('app.name');
        $result = $scanner->scan($this->laravel->basePath(), is_string($name) ? $name : null);

        $path = $this->outputPath();
        $writer->write($result->graph, $path, $result->metadata);
        $milliseconds = intdiv(hrtime(true) - $started, 1_000_000);

        $stats = [...$result->metadata['stats'], ...$result->graph->stats()];
        $certain = $stats['edges'] - $stats['inferred_edges'];
        $unresolved = count($result->metadata['unresolved']);

        if ($this->option('json')) {
            $this->line(json_encode([
                ...$stats,
                'certain_edges' => $certain,
                'unresolved' => $unresolved,
                'output' => $this->display($path),
                ...array_intersect_key($result->metadata, ['scan_mode' => true, 'fallback_reason' => true]),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        }

        $this->newLine();
        $this->table(['Node type', 'Nodes'], [
            ...$this->rows($stats['nodes_by_type']),
            ['Total', $stats['nodes']],
        ]);
        $this->table(['Edge type', 'Edges', 'Certain', 'Inferred'], [
            ...$this->edgeRows($result->graph),
            ['Total', $stats['edges'], $certain, $stats['inferred_edges']],
        ]);

        if (($result->metadata['scan_mode'] ?? null) === 'static') {
            $this->components->warn('Routes were read in static mode, not from the router: package routes are missing and others may be too.');
            $this->line("  Reason: {$result->metadata['fallback_reason']}");
        }
        if ($unresolved > 0) {
            $this->components->warn("{$unresolved} reference(s) could not be resolved (see metadata.unresolved).");
        }
        $this->components->info("Scanned {$stats['files_scanned']} files in {$milliseconds} ms → {$this->display($path)}");

        return self::SUCCESS;
    }

    private function outputPath(): string
    {
        $path = $this->option('output');
        if (! is_string($path) || $path === '') {
            return $this->laravel->storagePath('mapit/graph.json');
        }

        // Relative paths are relative to the app, not to wherever artisan was run from.
        return preg_match('#^([a-zA-Z]:)?[/\\\\]#', $path) ? $path : $this->laravel->basePath($path);
    }

    private function display(string $path): string
    {
        $base = $this->laravel->basePath().DIRECTORY_SEPARATOR;

        return str_starts_with($path, $base) ? substr($path, strlen($base)) : $path;
    }

    /**
     * @param  array<string, int>  $counts
     * @return list<array{string, int}>
     */
    private function rows(array $counts): array
    {
        return array_map(static fn (string $type, int $count): array => [$type, $count], array_keys($counts), array_values($counts));
    }

    /** @return list<array{string, int, int, int}> */
    private function edgeRows(Graph $graph): array
    {
        $rows = [];
        foreach ($graph->edges() as $edge) {
            $type = $edge->type->value;
            $rows[$type] ??= [$type, 0, 0, 0];
            $rows[$type][1]++;
            $rows[$type][$edge->confidence === Confidence::Certain ? 2 : 3]++;
        }
        ksort($rows, SORT_STRING);

        return array_values($rows);
    }
}
