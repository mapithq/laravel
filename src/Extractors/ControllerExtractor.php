<?php

namespace AbdullahDheir\Mapit\Extractors;

use AbdullahDheir\Mapit\Controllers\ClassKinds;
use AbdullahDheir\Mapit\Controllers\Finding;
use AbdullahDheir\Mapit\Controllers\MethodAnalyzer;
use AbdullahDheir\Mapit\Detect\Stack;
use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Evidence;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Routes\ClassLocator;
use AbdullahDheir\Mapit\Routes\RouteAction;
use AbdullahDheir\Mapit\Routes\RouteSource;
use AbdullahDheir\Mapit\Routes\RuntimeRouteReader;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use Illuminate\Contracts\Foundation\Application;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;

/**
 * What each routed action does, followed into the services it calls (ADR 0007).
 *
 * Nodes: `controller_action` and `service` (defined here); `form_request`, `model`,
 * `event`, `job`, `policy`, `page`, `external_api` (references).
 * Edges: `validated_by`, `calls`, `reads`, `writes`, `renders`, `navigates_to`,
 * `authorized_by`, `dispatches`, `requests_external`.
 */
final class ControllerExtractor implements Extractor
{
    /** How many services deep a chain is analysed: action -> 1 -> 2 -> 3. */
    public const MAX_DEPTH = 3;

    private const NAME = 'ControllerExtractor';

    private ProjectFiles $files;

    private Graph $graph;

    private ClassLocator $locator;

    private ClassKinds $kinds;

    private MethodAnalyzer $analyzer;

    /** @var array<string, string> route name => route id */
    private array $routes = [];

    /** @var array<string, list<string>> */
    private array $lines = [];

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
        $this->files = $files;
        $this->graph = $graph;
        $this->locator = new ClassLocator($files);
        $this->kinds = new ClassKinds($this->locator, $files);
        $this->analyzer = new MethodAnalyzer($this->locator, $this->kinds);
        $this->routes = $this->lines = [];

        $actions = [];
        foreach (RouteSource::definitions($files, $this->runtime) as $route) {
            if ($route->name !== null) {
                $this->routes[$route->name] = $route->id();
            }
            $id = $route->action->nodeId();
            if ($id !== null && ! $route->vendor) {
                $actions[$id] = $route->action;
            }
        }
        ksort($actions, SORT_STRING);

        // Level by level, so every service method is analysed at its shallowest depth.
        $queue = [];
        foreach ($actions as $id => $action) {
            $queue += $this->action($id, $action);
        }

        $visited = [];
        for ($depth = 1; $depth <= self::MAX_DEPTH && $queue !== []; $depth++) {
            $next = [];
            ksort($queue, SORT_STRING);
            foreach ($queue as $key => [$class, $method]) {
                if (isset($visited[$key])) {
                    continue;
                }
                $visited[$key] = true;
                $next += $this->service($class, $method);
            }
            $queue = $next;
        }
    }

    /** @return array<string, array{0: string, 1: string}> service methods to follow */
    private function action(string $id, RouteAction $action): array
    {
        if ($action->isClosure()) {
            $closure = $this->closureAt($action->file, $action->line);
            if ($closure === null) {
                return [];
            }
            $this->graph->addNode(new Node($id, NodeType::ControllerAction, 'closure', $action->file, $action->line, ['closure' => true], Confidence::Certain, [$this->evidence($action->file, $action->line)]));
            $this->validation($id, $closure, $action->file);

            return $this->emit($id, null, $this->analyzer->closure($closure, $action->file));
        }

        $found = $this->analyzer->find($action->class, $action->method);
        if ($found === null) {
            return [];
        }
        $line = $found['node']->name->getStartLine();
        $short = substr(strrchr('\\'.$action->class, '\\'), 1);
        $this->graph->addNode(new Node(
            $id, NodeType::ControllerAction, "{$short}@{$action->method}", $found['file'], $line,
            ['class' => $action->class, 'method' => $action->method],
            $action->inferred ? Confidence::Inferred : Confidence::Certain,
            [$this->evidence($found['file'], $line)],
        ));
        $this->validation($id, $found['node'], $found['file']);

        return $this->emit($id, $action->method, $this->analyzer->method($action->class, $action->method));
    }

    /** @return array<string, array{0: string, 1: string}> */
    private function service(string $class, string $method): array
    {
        return $this->emit("service:{$class}", $method, $this->analyzer->method($class, $method));
    }

    private function validation(string $from, FunctionLike $function, string $file): void
    {
        foreach ($function->getParams() as $param) {
            $class = $this->analyzer->typeName($param->type);
            if ($class === null || $this->kinds->of($class) !== ClassKinds::FORM_REQUEST || ! $param->var instanceof Expr\Variable) {
                continue;
            }
            $evidence = [$this->evidence($file, $param->getStartLine())];
            $to = "form_request:{$class}";
            $this->graph->addNode(new Node($to, NodeType::FormRequest, substr(strrchr('\\'.$class, '\\'), 1), null, null, [], Confidence::Certain, $evidence));
            $this->graph->addEdge(new Edge($from, $to, EdgeType::ValidatedBy, Confidence::Certain, $evidence, ['parameter' => '$'.$param->var->name, 'via' => 'type-hint']));
        }
    }

    /**
     * @param  list<Finding>  $findings
     * @return array<string, array{0: string, 1: string}>
     */
    private function emit(string $from, ?string $fromMethod, array $findings): array
    {
        $follow = [];
        foreach ($findings as $finding) {
            // `renders`, `navigates_to` and `authorized_by` cannot start in a service (schema section 8).
            if (! in_array(NodeType::fromId($from), $finding->type->allowedFrom(), true)) {
                continue;
            }

            $evidence = [$this->evidence($finding->file, $finding->line)];
            $target = $finding->target;
            $confidence = $finding->confidence;
            $nodeMeta = $finding->nodeMeta;
            $meta = $finding->meta;

            if ($finding->type === EdgeType::NavigatesTo) {
                if (isset($this->routes[$finding->label])) {
                    $target = $this->routes[$finding->label];
                } else {
                    $confidence = Confidence::Inferred;
                    $nodeMeta = ['unresolved' => true, 'name' => $finding->label];
                }
                $meta = ['route_name' => $finding->label];
            }
            if (in_array($finding->type, [EdgeType::Calls, EdgeType::Reads, EdgeType::Writes, EdgeType::Dispatches, EdgeType::RequestsExternal], true) && $fromMethod !== null) {
                $meta['from_method'] = $fromMethod;
            }

            $this->node($target, $finding, $confidence, $nodeMeta, $evidence);
            $this->graph->addEdge(new Edge($from, $target, $finding->type, $confidence, $evidence, $meta));

            if ($finding->follow !== null) {
                $follow[strtolower(implode('@', $finding->follow))] = $finding->follow;
            }
        }

        return $follow;
    }

    /** @param  list<Evidence>  $evidence */
    private function node(string $id, Finding $finding, Confidence $confidence, array $meta, array $evidence): void
    {
        $type = NodeType::fromId($id);
        // A resolved route is RouteExtractor's node; only an unresolved one needs a placeholder.
        if ($type === NodeType::Route && ! isset($meta['unresolved'])) {
            $label = $finding->label;
            $meta = ['name' => $label];
        }

        $file = $line = null;
        if ($type === NodeType::Service) {
            $found = $this->locator->declaration(substr($id, strlen('service:')));
            if ($found !== null) {
                $file = $found['file'];
                $line = $found['node']->name->getStartLine();
                array_unshift($evidence, $this->evidence($file, $line));
            }
        }

        $this->graph->addNode(new Node($id, $type, $finding->label, $file, $line, $meta, $confidence, $evidence));
    }

    private function closureAt(?string $file, ?int $line): ?FunctionLike
    {
        if ($file === null || $line === null) {
            return null;
        }
        $found = (new NodeFinder)->find(
            $this->locator->stmts($file),
            static fn ($n): bool => ($n instanceof Expr\Closure || $n instanceof Expr\ArrowFunction) && $n->getStartLine() === $line,
        );

        // A group closure and a route closure can open on one line: the innermost is the route's.
        return $found === [] ? null : end($found);
    }

    private function evidence(string $file, int $line): Evidence
    {
        $this->lines[$file] ??= preg_split('/\R/', $this->files->read($file));

        return new Evidence($file, $line, self::NAME, $this->lines[$file][$line - 1] ?? '');
    }
}
