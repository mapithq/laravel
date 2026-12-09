<?php

namespace AbdullahDheir\Mapit\Extractors;

use AbdullahDheir\Mapit\Detect\Stack;
use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Evidence;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Inertia\AliasMap;
use AbdullahDheir\Mapit\Inertia\PageResolver;
use AbdullahDheir\Mapit\Inertia\SharedProps;
use AbdullahDheir\Mapit\Support\ProjectFiles;

/**
 * The Inertia layer (ADR 0025). The server side is read where it already is: `Route::inertia()`
 * (RouteExtractor) and `Inertia::render()` / `inertia()` (ControllerExtractor) emit the
 * `page:inertia::<Name>` nodes and their `renders` edges. This extractor runs after them and
 * gives each page its component file, its client and the props its callers pass, and puts the
 * props `HandleInertiaRequests::share()` adds on every page on the middleware that shares them.
 *
 * Nodes: `page` (defined at its component file), `middleware`. No edges.
 * Runs only when `inertiajs/inertia-laravel` is in `composer.json`.
 */
final class InertiaExtractor implements Extractor
{
    private const NAME = 'InertiaExtractor';

    private const PREFIX = 'page:inertia::';

    /** Kept from `supports()`, which every scan calls first, for the client of each page. */
    private ?Stack $stack = null;

    public function supports(Stack $stack): bool
    {
        $this->stack = $stack;

        return $stack->hasInertiaServer;
    }

    public function extract(ProjectFiles $files, Graph $graph): void
    {
        $this->pages($files, $graph);
        $this->sharedProps($files, $graph);
    }

    private function pages(ProjectFiles $files, Graph $graph): void
    {
        $props = $this->propsByPage($graph);
        $resolver = new PageResolver($files, AliasMap::for($files));

        foreach ($graph->nodes() as $node) {
            if ($node->type !== NodeType::Page || ! str_starts_with($node->id, self::PREFIX)) {
                continue;
            }
            $component = substr($node->id, strlen(self::PREFIX));
            $found = $resolver->resolve($component);
            $meta = ['component' => $component, ...($props[$node->id] ?? ['props_complete' => true])];

            if ($found === null) {
                $graph->addNode(new Node($node->id, NodeType::Page, $component, null, null, [...$meta, 'missing_component' => true], Confidence::Certain, [$node->evidence[0]]));

                continue;
            }

            $client = $this->client($found['file']);
            $graph->addNode(new Node(
                $node->id, NodeType::Page, $component, $found['file'], 1,
                array_filter([...$meta, 'client' => $client, 'file_via' => $found['via']], static fn ($value): bool => $value !== null),
                Confidence::Certain, [$this->evidence($files, $found['file'], 1)],
            ));
        }
    }

    /**
     * What every call that renders a page passes: all the keys, how each loads, and whether
     * every call listed its props as a plain array.
     *
     * @return array<string, array<string, mixed>>
     */
    private function propsByPage(Graph $graph): array
    {
        $byPage = [];
        foreach ($graph->edges() as $edge) {
            if ($edge->type->value !== 'renders' || ! str_starts_with($edge->to, self::PREFIX)) {
                continue;
            }
            $page = &$byPage[$edge->to];
            $page ??= ['props' => [], 'prop_flags' => [], 'props_complete' => true];

            foreach ($edge->meta['props'] ?? [] as $prop) {
                $page['props'][$prop] = true;
            }
            foreach ($edge->meta['prop_flags'] ?? [] as $prop => $flags) {
                $page['prop_flags'][$prop] = array_values(array_unique([...($page['prop_flags'][$prop] ?? []), ...$flags]));
            }
            $page['props_complete'] = $page['props_complete'] && ($edge->meta['props_complete'] ?? true);
            unset($page);
        }

        foreach ($byPage as &$page) {
            $keys = array_keys($page['props']);
            sort($keys, SORT_STRING);
            ksort($page['prop_flags'], SORT_STRING);
            $page = array_filter([...$page, 'props' => $keys], static fn ($value): bool => $value !== []);
        }

        return $byPage;
    }

    /** The client that renders a component file: the extension says it, the packages in `package.json` pick between versions. */
    private function client(string $file): ?string
    {
        $clients = $this->stack->inertiaClients ?? [];

        return match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'vue' => in_array('vue3', $clients, true) ? 'vue3' : (in_array('vue2', $clients, true) ? 'vue2' : 'vue'),
            'jsx', 'tsx' => 'react',
            'svelte' => 'svelte',
            default => count($clients) === 1 ? $clients[0] : null,
        };
    }

    private function sharedProps(ProjectFiles $files, Graph $graph): void
    {
        foreach ((new SharedProps($files))->all() as $shared) {
            $graph->addNode(new Node(
                "middleware:{$shared['class']}", NodeType::Middleware, $shared['class'], $shared['file'], $shared['line'],
                array_filter(['inertia' => true, 'shared_props' => $shared['paths']], static fn ($value): bool => $value !== []),
                Confidence::Certain, [$this->evidence($files, $shared['file'], $shared['share'])],
            ));
        }
    }

    private function evidence(ProjectFiles $files, string $file, int $line): Evidence
    {
        $lines = preg_split('/\R/', $files->read($file)) ?: [];

        return new Evidence($file, $line, self::NAME, $lines[$line - 1] ?? '');
    }
}
