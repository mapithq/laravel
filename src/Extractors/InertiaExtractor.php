<?php

namespace AbdullahDheir\Mapit\Extractors;

use AbdullahDheir\Mapit\Controllers\ClassKinds;
use AbdullahDheir\Mapit\Detect\Stack;
use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Evidence;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Inertia\AliasMap;
use AbdullahDheir\Mapit\Inertia\PageResolver;
use AbdullahDheir\Mapit\Inertia\RoutePattern;
use AbdullahDheir\Mapit\Inertia\Scan\ClientElement;
use AbdullahDheir\Mapit\Inertia\Scan\ReactReader;
use AbdullahDheir\Mapit\Inertia\Scan\ScriptCall;
use AbdullahDheir\Mapit\Inertia\Scan\SvelteReader;
use AbdullahDheir\Mapit\Inertia\Scan\VueReader;
use AbdullahDheir\Mapit\Inertia\SharedProps;
use AbdullahDheir\Mapit\Routes\ClassLocator;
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
        $shared = $this->sharedProps($files, $graph);
        $this->clients($files, $graph, $shared);
    }

    /**
     * The links, forms and buttons of every page whose component is a Vue file (ADR 0026).
     *
     * @param  array<string, array{ability: string, model: string}>  $abilities  `share()` keys that hold `can('x', Model::class)`
     */
    private function clients(ProjectFiles $files, Graph $graph, array $abilities): void
    {
        $locator = new ClassLocator($files);
        $kinds = new ClassKinds($locator, $files);
        $routes = $this->routes($graph);

        foreach ($graph->nodes() as $page) {
            if ($page->type !== NodeType::Page || ! str_starts_with($page->id, self::PREFIX) || $page->file === null) {
                continue;
            }
            $component = substr($page->id, strlen(self::PREFIX));
            $elements = match (strtolower(pathinfo($page->file, PATHINFO_EXTENSION))) {
                'vue' => VueReader::read($files->read($page->file)),
                'jsx', 'tsx' => ReactReader::read($files->read($page->file)),
                'svelte' => SvelteReader::read($files->read($page->file)),
                default => null,
            };
            if ($elements === null) {
                continue;
            }
            $graph->addNode(new Node($page->id, NodeType::Page, $component, $page->file, $page->line, [...$page->meta, 'scan' => 'php'], Confidence::Certain, $page->evidence));

            $seen = [];
            foreach ($elements as $element) {
                $key = "{$element->kind}:{$element->method}:{$element->target}";
                $seen[$key] = ($seen[$key] ?? 0) + 1;
                $id = "ui_element:inertia::{$component}:{$key}".($seen[$key] > 1 ? "~{$seen[$key]}" : '');
                $this->element($files, $graph, $page, $component, $id, $element, $routes, $abilities, $locator, $kinds);
            }
        }
    }

    /**
     * @param  list<array{id: string, uri: string, methods: list<string>}>  $routes
     * @param  array<string, array{ability: string, model: string}>  $abilities
     */
    private function element(ProjectFiles $files, Graph $graph, Node $page, string $component, string $id, ClientElement $element, array $routes, array $abilities, ClassLocator $locator, ClassKinds $kinds): void
    {
        $file = (string) $page->file;
        $visible = implode(' && ', array_column($element->conditions, 'expr'));
        $lines = array_values(array_unique([$element->line, ...$element->lines]));
        sort($lines);
        $evidence = array_map(fn (int $line): Evidence => $this->evidence($files, $file, $line), $lines);

        $graph->addNode(new Node(
            $id, NodeType::UiElement, $element->label, $file, $element->line,
            array_filter([
                'page' => $component, 'client' => $page->meta['client'] ?? null, 'kind' => $element->kind, 'method' => $element->method,
                'target' => $element->target, 'target_kind' => $element->targetKind, 'visible_if' => $visible,
            ], static fn ($value): bool => $value !== null && $value !== ''),
            Confidence::Certain, $evidence,
        ));
        $graph->addEdge(new Edge($page->id, $id, EdgeType::Contains, Confidence::Certain, [$evidence[0]]));

        $type = $element->kind === 'form' || $element->method !== 'GET' ? EdgeType::SubmitsTo : EdgeType::NavigatesTo;
        $meta = $element->only === [] ? [] : ['only' => $element->only];
        $target = $this->path($element->target);
        if ($element->targetKind === ScriptCall::LITERAL && $target !== null) {
            $route = $element->method === 'GET' ? "route:?:{$target}" : "route:?:{$element->method}:{$target}";
            $graph->addNode(new Node(
                $route, NodeType::Route, $target, null, null,
                array_filter(['uri' => $target, 'method' => $element->method === 'GET' ? null : $element->method]),
                Confidence::Certain, $evidence,
            ));
            $graph->addEdge(new Edge($id, $route, $type, Confidence::Certain, $evidence, $meta));
        } elseif ($element->targetKind === ScriptCall::PATTERN && $target !== null) {
            $matches = array_values(array_filter($routes, static fn (array $route): bool => in_array($element->method, $route['methods'], true) && RoutePattern::matches($target, $route['uri'])));
            if (count($matches) === 1) {
                $graph->addEdge(new Edge($id, $matches[0]['id'], $type, Confidence::Inferred, $evidence, [...$meta, 'via' => 'url-pattern']));
            }
        }

        // A condition reads `auth.can.update` as `$page.props.auth.can.update`, `props.auth.can.update`
        // or plain `auth.can.update`: the shared key, not preceded by another name.
        foreach ($element->conditions as $condition) {
            foreach ($abilities as $path => $can) {
                if (preg_match('/(?<![\w$])'.preg_quote($path, '/').'(?![\w$])/', $condition['expr']) === 1) {
                    $this->authorizedBy($files, $graph, $id, $file, $condition['line'], $can, $locator, $kinds);
                }
            }
        }
    }

    /** The URL path of a literal or pattern target: no query, no fragment, no trailing slash, and it has to start with `/`. */
    private function path(string $target): ?string
    {
        $path = preg_split('/[?#]/', $target, 2)[0];
        if (! str_starts_with($path, '/')) {
            return null;
        }

        return strlen($path) > 1 ? rtrim($path, '/') : $path;
    }

    /** @return list<array{id: string, uri: string, methods: list<string>}> */
    private function routes(Graph $graph): array
    {
        $routes = [];
        foreach ($graph->nodes() as $node) {
            if ($node->type === NodeType::Route && ! str_starts_with($node->id, 'route:?:') && isset($node->meta['uri']) && ! isset($node->meta['domain'])) {
                $routes[] = ['id' => $node->id, 'uri' => (string) $node->meta['uri'], 'methods' => array_values($node->meta['methods'] ?? [])];
            }
        }

        return $routes;
    }

    /** @param  array{ability: string, model: string}  $can */
    private function authorizedBy(ProjectFiles $files, Graph $graph, string $element, string $file, int $line, array $can, ClassLocator $locator, ClassKinds $kinds): void
    {
        $policy = $locator->declaration($can['model']) === null ? null : $kinds->policyFor($can['model']);
        if ($policy === null) {
            return; // no policy to point at: the `visible_if` on the element is what is known
        }
        $class = $policy['class'];
        $declared = $locator->declaration($class);
        $evidence = $this->evidence($files, $file, $line);
        $graph->addNode(new Node(
            "policy:{$class}", NodeType::Policy, substr(strrchr('\\'.$class, '\\'), 1),
            $declared['file'] ?? null, $declared === null ? null : $declared['node']->name->getStartLine(),
            [], Confidence::Inferred, [$evidence],
        ));
        $graph->addEdge(new Edge($element, "policy:{$class}", EdgeType::AuthorizedBy, Confidence::Inferred, [$evidence], ['ability' => $can['ability'], 'via' => 'shared-prop']));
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

    /** @return array<string, array{ability: string, model: string}> */
    private function sharedProps(ProjectFiles $files, Graph $graph): array
    {
        $abilities = [];
        foreach ((new SharedProps($files))->all() as $shared) {
            $abilities = [...$abilities, ...$shared['abilities']];
            $graph->addNode(new Node(
                "middleware:{$shared['class']}", NodeType::Middleware, $shared['class'], $shared['file'], $shared['line'],
                array_filter(['inertia' => true, 'shared_props' => $shared['paths']], static fn ($value): bool => $value !== []),
                Confidence::Certain, [$this->evidence($files, $shared['file'], $shared['share'])],
            ));
        }

        return $abilities;
    }

    private function evidence(ProjectFiles $files, string $file, int $line): Evidence
    {
        $lines = preg_split('/\R/', $files->read($file)) ?: [];

        return new Evidence($file, $line, self::NAME, $lines[$line - 1] ?? '');
    }
}
