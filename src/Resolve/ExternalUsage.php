<?php

namespace AbdullahDheir\Mapit\Resolve;

use AbdullahDheir\Mapit\Externals\ServiceConfig;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Evidence;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Support\ProjectFiles;

/**
 * Sums up each `external_api` node after linking: which entry points reach it, from how
 * many places, and what `config/services.php` says about it.
 */
final class ExternalUsage
{
    private const EXTRACTOR = 'ExternalUsage';

    public function apply(Graph $graph, ProjectFiles $files): void
    {
        $requests = $callers = [];
        foreach ($graph->edges() as $edge) {
            if ($edge->type === EdgeType::RequestsExternal) {
                $requests[Node::canonicalId($edge->to)][] = $edge;
            } elseif ($edge->type === EdgeType::Calls) {
                $callers[$this->step($edge->to, $edge->meta['method'] ?? '')][] = $edge;
            }
        }

        $services = (new ServiceConfig($files))->services();
        foreach ($graph->nodes() as $node) {
            if ($node->type !== NodeType::ExternalApi) {
                continue;
            }
            $edges = $requests[Node::canonicalId($node->id)] ?? [];
            $sites = [];
            foreach ($edges as $edge) {
                foreach ($edge->evidence as $evidence) {
                    $sites["{$evidence->file}:{$evidence->line}"] = true;
                }
            }
            $meta = ['call_sites' => count($sites), 'used_by' => $this->entryPoints($edges, $callers)];
            $extra = [];

            $name = str_starts_with($node->id, 'external_api:service:') ? substr($node->id, strlen('external_api:service:')) : null;
            $service = $name === null ? null : ($services[$name] ?? null);
            if ($service !== null) {
                $meta['config_keys'] = $service['keys'];
                if ($service['host'] !== null) {
                    $meta['host'] = $service['host'];
                }
                // Not the source line: it may carry an env() default.
                $extra[] = new Evidence(ServiceConfig::SERVICES_FILE, $service['line'], self::EXTRACTOR, "'{$name}' => [...]");
            }

            $graph->addNode(new Node($node->id, $node->type, $node->label, null, null, $meta, $node->confidence, [...$node->evidence, ...$extra]));
        }
    }

    /**
     * Walks back from each call, one method at a time: whatever is not a service is an entry point.
     *
     * @param  list<Edge>  $edges
     * @param  array<string, list<Edge>>  $callers  `calls` edges by service method
     * @return list<string>
     */
    private function entryPoints(array $edges, array $callers): array
    {
        $found = $seen = [];
        while ($edges !== []) {
            $edge = array_pop($edges);
            if (NodeType::fromId($edge->from) !== NodeType::Service) {
                $found[$edge->from] = true;

                continue;
            }
            $step = $this->step($edge->from, $edge->meta['from_method'] ?? '');
            if (! isset($seen[$step])) {
                $seen[$step] = true;
                array_push($edges, ...($callers[$step] ?? []));
            }
        }
        $found = array_keys($found);
        sort($found, SORT_STRING);

        return $found;
    }

    private function step(string $service, string $method): string
    {
        return strtolower("{$service}@{$method}");
    }
}
