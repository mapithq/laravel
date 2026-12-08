<?php

namespace AbdullahDheir\Mapit\Extractors;

use AbdullahDheir\Mapit\Detect\Stack;
use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Evidence;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Middleware\MiddlewareRegistry;
use AbdullahDheir\Mapit\Routes\ClassLocator;
use AbdullahDheir\Mapit\Routes\MiddlewareUse;
use AbdullahDheir\Mapit\Routes\RouteDefinition;
use AbdullahDheir\Mapit\Routes\RouteSource;
use AbdullahDheir\Mapit\Routes\RuntimeRouteReader;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use Illuminate\Contracts\Foundation\Application;
use Throwable;

/**
 * Routes, the actions that handle them and the middleware that protects them
 * (ADR 0006). Reads the booted Router when given one and falls back to parsing
 * `routes/*.php`; both produce the same `RouteDefinition`s, so the graph does not
 * depend on which source was used.
 *
 * Nodes: `route`, `controller_action`, `middleware`.
 * Edges: `handled_by` (route -> controller_action), `protected_by` (route -> middleware).
 */
final class RouteExtractor implements Extractor
{
    private const NAME = 'RouteExtractor';

    private ?string $fallbackReason = null;

    public function __construct(private readonly ?RuntimeRouteReader $runtime = null) {}

    /** Why the last `extract()` read route files instead of the router; null when it used the router. */
    public function fallbackReason(): ?string
    {
        return $this->fallbackReason;
    }

    public static function forApplication(Application $app): self
    {
        return new self(new RuntimeRouteReader($app->make('router'), $app->basePath()));
    }

    public function supports(Stack $stack): bool
    {
        return true;
    }

    public function extract(ProjectFiles $files, Graph $graph): void
    {
        $definitions = RouteSource::definitions($files, $this->runtime, $this->fallbackReason);

        $locator = new ClassLocator($files);
        $registry = new MiddlewareRegistry($files);
        $redirects = [];
        $byUri = [];
        foreach ($definitions as $definition) {
            $evidence = $this->add($definition, $locator, $registry, $files, $graph);
            if ($evidence === null) {
                continue;
            }
            if ($definition->action->isRedirect()) {
                $redirects[] = [$definition, $evidence];
            }
            if ($definition->domain === null && in_array('GET', $definition->methods, true)) {
                $byUri[$definition->uri][] = $definition->id();
            }
        }

        // Redirect targets are resolved once every route is known.
        foreach ($redirects as [$definition, $evidence]) {
            $this->addRedirect($definition, $evidence, $byUri, $graph);
        }
    }

    /** @return Evidence|null the route's evidence, or null when the route had nothing to cite and was skipped */
    private function add(RouteDefinition $route, ClassLocator $locator, MiddlewareRegistry $registry, ProjectFiles $files, Graph $graph): ?Evidence
    {
        $evidence = $this->evidence($route->file, $route->line, $route->snippet);
        $routeEvidence = $evidence ?? $this->actionEvidence($route);
        if ($routeEvidence === null) {
            return null;
        }

        $action = $route->action;
        $meta = array_filter([
            'methods' => $route->methods,
            'uri' => $route->uri,
            'name' => $route->name,
            'domain' => $route->domain,
            'view' => $action->isView() ? $action->target : null,
            'redirect' => $action->isRedirect() ? $action->target : null,
            'status' => $action->isRedirect() ? $action->status : null,
            'vendor' => $route->vendor ? true : null,
            'package' => $route->package,
        ], static fn ($v): bool => $v !== null);

        $graph->addNode(new Node(
            $route->id(), NodeType::Route, implode('|', $route->methods).' '.$route->uri,
            $evidence === null ? null : $route->file, $evidence === null ? null : $route->line,
            $meta, Confidence::Certain, [$routeEvidence],
        ));

        if ($action->isView()) {
            $this->addView($route, $routeEvidence, $graph);
        } else {
            $this->addAction($route, $routeEvidence, $locator, $files, $graph);
        }

        foreach ($route->middleware as $position => $use) {
            $this->addMiddleware($route, $use, $position, $locator, $registry, $files, $graph);
        }

        return $routeEvidence;
    }

    /** `Route::view()`: the route renders a page. No controller_action; the page node is a reference until BladeExtractor defines it. */
    private function addView(RouteDefinition $route, Evidence $evidence, Graph $graph): void
    {
        $page = 'page:'.$route->action->target;

        $graph->addNode(new Node($page, NodeType::Page, $route->action->target, null, null, [], Confidence::Certain, [$evidence]));
        $graph->addEdge(new Edge($route->id(), $page, EdgeType::Renders, Confidence::Certain, [$evidence], ['via' => 'Route::view']));
    }

    /**
     * `Route::redirect()`: navigates_to the route that serves the destination path. A full URL
     * has no route to point at (meta only). A path nothing serves becomes an unresolved
     * placeholder (`route:?:<path>`) and the edge is `inferred`; several matches are all linked, `inferred`.
     *
     * @param  array<string, list<string>>  $byUri
     */
    private function addRedirect(RouteDefinition $route, Evidence $evidence, array $byUri, Graph $graph): void
    {
        $destination = $route->action->target;
        if (preg_match('#^([a-z][a-z0-9+.-]*:)?//#i', $destination)) {
            return;
        }

        $uri = RouteDefinition::normalizeUri((string) (parse_url($destination, PHP_URL_PATH) ?? '/'));
        $targets = array_values(array_unique($byUri[$uri] ?? []));
        sort($targets, SORT_STRING);

        $confidence = count($targets) === 1 ? Confidence::Certain : Confidence::Inferred;
        if ($targets === []) {
            $placeholder = "route:?:{$uri}";
            $graph->addNode(new Node($placeholder, NodeType::Route, $uri, null, null, ['unresolved' => true, 'uri' => $uri], Confidence::Inferred, [$evidence]));
            $targets = [$placeholder];
        }

        foreach ($targets as $target) {
            if ($target === $route->id()) {
                continue;
            }
            $graph->addEdge(new Edge(
                $route->id(), $target, EdgeType::NavigatesTo, $confidence, [$evidence],
                ['via' => 'redirect', 'status' => $route->action->status],
            ));
        }
    }

    private function addAction(RouteDefinition $route, Evidence $routeEvidence, ClassLocator $locator, ProjectFiles $files, Graph $graph): void
    {
        $action = $route->action;
        $id = $action->nodeId();
        if ($id === null) {
            return; // not resolvable statically: no node, no edge
        }

        if ($route->vendor) {
            // A package's controller: a node so the edge is valid, nothing deeper. Its file is not the app's to analyse.
            $short = $action->isClosure() ? 'closure' : substr(strrchr('\\'.$action->class, '\\'), 1)."@{$action->method}";
            $graph->addNode(new Node(
                $id, NodeType::ControllerAction, $short, null, null,
                array_filter(['class' => $action->class, 'method' => $action->method, 'closure' => $action->isClosure() ? true : null, 'vendor' => true, 'package' => $route->package], static fn ($v): bool => $v !== null),
                Confidence::Certain, [$routeEvidence],
            ));
            $graph->addEdge(new Edge($route->id(), $id, EdgeType::HandledBy, Confidence::Certain, [$routeEvidence]));

            return;
        }

        if ($action->isClosure()) {
            $closure = new Evidence($action->file, $action->line, self::NAME, $this->sourceLine($files, $action->file, $action->line));
            $graph->addNode(new Node($id, NodeType::ControllerAction, 'closure', $action->file, $action->line, ['closure' => true], Confidence::Certain, [$closure]));
        } else {
            $at = $action->file !== null && $action->line !== null
                ? ['file' => $action->file, 'line' => $action->line]
                : $locator->method($action->class, $action->method);
            $evidence = [$routeEvidence];
            if ($at !== null) {
                array_unshift($evidence, new Evidence($at['file'], $at['line'], self::NAME, $this->sourceLine($files, $at['file'], $at['line'])));
            }
            $short = substr(strrchr('\\'.$action->class, '\\'), 1);
            $graph->addNode(new Node(
                $id, NodeType::ControllerAction, "{$short}@{$action->method}",
                $at['file'] ?? null, $at['line'] ?? null,
                ['class' => $action->class, 'method' => $action->method],
                $action->inferred ? Confidence::Inferred : Confidence::Certain,
                $evidence,
            ));
        }

        $graph->addEdge(new Edge(
            $route->id(), $id, EdgeType::HandledBy,
            $action->inferred ? Confidence::Inferred : Confidence::Certain,
            [$routeEvidence],
        ));
    }

    private function addMiddleware(RouteDefinition $route, MiddlewareUse $use, int $position, ClassLocator $locator, MiddlewareRegistry $registry, ProjectFiles $files, Graph $graph): void
    {
        $evidence = new Evidence($use->file, $use->line, self::NAME, $use->snippet);
        $confidence = $use->inferred ? Confidence::Inferred : Confidence::Certain;
        $label = substr($use->id, strlen('middleware:'));
        $name = str_starts_with($label, 'group:') ? substr($label, 6) : $label;

        $meta = [];
        $found = [$evidence];
        $file = $line = null;
        $group = $registry->group($name);
        if ($group !== null || $name !== $label) {
            $label = "group:{$name}";
            $meta = ['group' => $name];
            if ($group !== null) {
                $meta['members'] = $group['members'];
                if ($group['partial']) {
                    $meta['partial'] = true;
                }
                if ($group['file'] !== null) {
                    $found[] = new Evidence($group['file'], $group['line'], self::NAME, $this->sourceLine($files, $group['file'], $group['line']));
                }
            }
        } elseif (($resolved = $registry->resolve($name)) !== null) {
            $meta = ['class' => $resolved['class'], 'via' => $resolved['via']];
            if ($resolved['file'] !== null) {
                $found[] = new Evidence($resolved['file'], $resolved['line'], self::NAME, $this->sourceLine($files, $resolved['file'], $resolved['line']));
            }
            $declared = $locator->declaration($resolved['class']);
            if ($declared !== null) {
                ['file' => $file, 'node' => $node] = $declared;
                $line = $node->getStartLine();
            }
        }

        $id = "middleware:{$label}";
        $graph->addNode(new Node($id, NodeType::Middleware, $label, $file, $line, $meta, $confidence, $found));
        $graph->addEdge(new Edge(
            $route->id(), $id, EdgeType::ProtectedBy, $confidence, [$evidence],
            ['parameters' => $use->parameters, 'position' => $position],
        ));
    }

    private function evidence(?string $file, ?int $line, string $snippet): ?Evidence
    {
        return $file === null || $line === null ? null : new Evidence($file, $line, self::NAME, $snippet);
    }

    private function actionEvidence(RouteDefinition $route): ?Evidence
    {
        $action = $route->action;

        return $action->file === null || $action->line === null
            ? null
            : new Evidence($action->file, $action->line, self::NAME, $route->snippet);
    }

    private function sourceLine(ProjectFiles $files, string $file, int $line): string
    {
        try {
            return preg_split('/\R/', $files->read($file))[$line - 1] ?? '';
        } catch (Throwable) {
            return '';
        }
    }
}
