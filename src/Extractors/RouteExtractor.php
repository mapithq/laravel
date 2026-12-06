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
use AbdullahDheir\Mapit\Routes\ClassLocator;
use AbdullahDheir\Mapit\Routes\MiddlewareUse;
use AbdullahDheir\Mapit\Routes\RouteDefinition;
use AbdullahDheir\Mapit\Routes\RuntimeRouteReader;
use AbdullahDheir\Mapit\Routes\StaticRouteReader;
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

    public function __construct(private readonly ?RuntimeRouteReader $runtime = null) {}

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
        $definitions = (new StaticRouteReader)->read($files);

        if ($this->runtime !== null) {
            try {
                $definitions = $this->runtime->read($definitions);
            } catch (Throwable) {
                // The app could not boot or the router is unreadable: keep the static result.
            }
        }

        $locator = new ClassLocator($files);
        foreach ($definitions as $definition) {
            $this->add($definition, $locator, $files, $graph);
        }
    }

    private function add(RouteDefinition $route, ClassLocator $locator, ProjectFiles $files, Graph $graph): void
    {
        $evidence = $this->evidence($route->file, $route->line, $route->snippet);
        $actionEvidence = $this->actionEvidence($route);
        $routeEvidence = $evidence ?? $actionEvidence;
        if ($routeEvidence === null) {
            return;
        }

        $meta = array_filter([
            'methods' => $route->methods,
            'uri' => $route->uri,
            'name' => $route->name,
            'domain' => $route->domain,
        ], static fn ($v): bool => $v !== null);

        $graph->addNode(new Node(
            $route->id(), NodeType::Route, implode('|', $route->methods).' '.$route->uri,
            $evidence === null ? null : $route->file, $evidence === null ? null : $route->line,
            $meta, Confidence::Certain, [$routeEvidence],
        ));

        $this->addAction($route, $routeEvidence, $locator, $files, $graph);

        foreach ($route->middleware as $position => $use) {
            $this->addMiddleware($route, $use, $position, $graph);
        }
    }

    private function addAction(RouteDefinition $route, Evidence $routeEvidence, ClassLocator $locator, ProjectFiles $files, Graph $graph): void
    {
        $action = $route->action;
        $id = $action->nodeId();
        if ($id === null) {
            return; // not resolvable statically: no node, no edge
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

    private function addMiddleware(RouteDefinition $route, MiddlewareUse $use, int $position, Graph $graph): void
    {
        $evidence = new Evidence($use->file, $use->line, self::NAME, $use->snippet);
        $confidence = $use->inferred ? Confidence::Inferred : Confidence::Certain;
        $label = substr($use->id, strlen('middleware:'));

        $graph->addNode(new Node(
            $use->id, NodeType::Middleware, $label, null, null,
            str_starts_with($label, 'group:') ? ['group' => substr($label, 6)] : [],
            $confidence, [$evidence],
        ));
        $graph->addEdge(new Edge(
            $route->id(), $use->id, EdgeType::ProtectedBy, $confidence, [$evidence],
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
