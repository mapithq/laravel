<?php

namespace AbdullahDheir\Mapit\Extractors;

use AbdullahDheir\Mapit\Controllers\ChainWalker;
use AbdullahDheir\Mapit\Controllers\ClassKinds;
use AbdullahDheir\Mapit\Controllers\QueueMeta;
use AbdullahDheir\Mapit\Detect\Stack;
use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Evidence;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use PhpParser\Node as Ast;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * Events and who listens to them (ADR 0019): `$listen` of an event service provider,
 * `Event::listen()`, and discovery by type-hint in a `Listeners` namespace.
 *
 * Nodes: `event`, `listener`. Edges: `listens`, and what the listener method does.
 */
final class EventExtractor implements Extractor
{
    private const NAME = 'EventExtractor';

    private const PROVIDER = 'Illuminate\Foundation\Support\Providers\EventServiceProvider';

    private Graph $graph;

    private ChainWalker $walker;

    /** @var array<string, true> `listener|event|method` already drawn */
    private array $seen = [];

    /** @var array<string, array{0: string, 1: string}> services to follow */
    private array $queue = [];

    public function supports(Stack $stack): bool
    {
        return true;
    }

    public function extract(ProjectFiles $files, Graph $graph): void
    {
        $this->graph = $graph;
        $this->walker = new ChainWalker($files, $graph, self::NAME);
        $this->seen = $this->queue = [];

        $paths = $files->app();
        if (is_file($files->path('bootstrap/app.php'))) {
            $paths[] = 'bootstrap/app.php';
        }

        // Registrations first: discovery does not repeat what is already written down.
        // Files are read again in the second pass: holding their ASTs would defeat the cache bound.
        foreach ($paths as $file) {
            foreach ((new NodeFinder)->findInstanceOf($files->stmts($file), Stmt\Class_::class) as $class) {
                if ($class->extends?->toString() === self::PROVIDER) {
                    $this->provider($file, $class);
                }
            }
            foreach ((new NodeFinder)->findInstanceOf($files->stmts($file), Expr\StaticCall::class) as $call) {
                if ($call->class instanceof Name && in_array($call->class->toString(), ['Illuminate\Support\Facades\Event', 'Event'], true)
                    && $call->name instanceof Ast\Identifier && $call->name->toString() === 'listen') {
                    $this->listen($file, $call);
                }
            }
        }

        foreach ($paths as $file) {
            foreach ((new NodeFinder)->findInstanceOf($files->stmts($file), Stmt\Class_::class) as $class) {
                $name = $class->namespacedName?->toString();
                if ($name === null || $class->isAbstract()) {
                    continue;
                }
                if ($this->walker->kinds->of($name) === ClassKinds::EVENT) {
                    $this->event($name, $this->walker->evidence($file, $class->name->getStartLine()));
                }
                if (str_contains("\\{$name}", '\\Listeners\\')) {
                    $this->discover($file, $class);
                }
            }
        }

        $this->walker->follow($this->queue);
    }

    private function provider(string $file, Stmt\Class_ $class): void
    {
        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $prop) {
                if ($prop->name->toString() !== 'listen' || ! $prop->default instanceof Expr\Array_) {
                    continue;
                }
                foreach ($prop->default->items as $item) {
                    $event = $this->eventName($item->key);
                    if ($event === null || ! $item->value instanceof Expr\Array_) {
                        continue;
                    }
                    foreach ($item->value->items as $listener) {
                        [$name, $method] = $this->listenerName($listener->value);
                        if ($name !== null) {
                            $this->listens($name, $method, $event, 'registered', $file, $listener->getStartLine());
                        }
                    }
                }
            }
        }
    }

    private function listen(string $file, Expr\StaticCall $call): void
    {
        $args = $call->getArgs();
        $first = $args[0]->value ?? null;
        $second = $args[1]->value ?? null;
        if ($first === null) {
            return;
        }
        $line = $call->getStartLine();

        // `Event::listen(fn (X $e) => ...)` and `Event::listen(Listener::class)`: the type-hint names the event.
        if ($second === null) {
            if ($first instanceof Expr\Closure || $first instanceof Expr\ArrowFunction) {
                $this->closure($file, $first, $this->hinted($first->getParams()));
            } elseif (($name = ClassKinds::classConstant($first)) !== null) {
                $method = $this->handler($name);
                $found = $this->walker->analyzer->find($name, $method);
                foreach ($this->hinted($found['node']->params ?? []) as $event) {
                    $this->listens($name, $method, $event, 'Event::listen', $file, $line);
                }
            }

            return;
        }

        $events = [];
        foreach ($first instanceof Expr\Array_ ? array_map(static fn ($i) => $i->value, $first->items) : [$first] as $expr) {
            if (($event = $this->eventName($expr)) !== null) {
                $events[] = $event;
            }
        }
        if ($second instanceof Expr\Closure || $second instanceof Expr\ArrowFunction) {
            $this->closure($file, $second, $events);

            return;
        }
        [$name, $method] = $this->listenerName($second);
        if ($name !== null) {
            foreach ($events as $event) {
                $this->listens($name, $method, $event, 'Event::listen', $file, $line);
            }
        }
    }

    /** @param  list<string>  $events */
    private function closure(string $file, Expr\Closure|Expr\ArrowFunction $closure, array $events): void
    {
        if ($events === []) {
            return;
        }
        $line = $closure->getStartLine();
        $id = "listener:closure@{$file}:{$line}";
        $evidence = $this->walker->evidence($file, $line);
        $this->graph->addNode(new Node($id, NodeType::Listener, 'closure', $file, $line, ['closure' => true], Confidence::Certain, [$evidence]));
        foreach ($events as $event) {
            $this->event($event, $evidence);
            $this->graph->addEdge(new Edge($id, "event:{$event}", EdgeType::Listens, Confidence::Certain, [$evidence], ['via' => 'Event::listen']));
        }
        $this->queue += $this->walker->emit($id, null, $this->walker->analyzer->closure($closure, $file));
    }

    private function discover(string $file, Stmt\Class_ $class): void
    {
        $name = $class->namespacedName->toString();
        foreach ($class->getMethods() as $method) {
            $handler = $method->name->toString();
            if (! $method->isPublic() || $method->isStatic() || ($handler !== '__invoke' && ! str_starts_with($handler, 'handle'))) {
                continue;
            }
            foreach ($this->hinted($method->params) as $event) {
                $this->listens($name, $handler, $event, 'type-hint', $file, $method->name->getStartLine());
            }
        }
    }

    private function listens(string $listener, string $method, string $event, string $via, string $file, int $line): void
    {
        $key = strtolower("{$listener}|{$event}|{$method}");
        if (isset($this->seen[$key])) {
            return;
        }
        $this->seen[$key] = true;

        $evidence = $this->walker->evidence($file, $line);
        $found = $this->walker->locator->declaration($listener);
        $this->graph->addNode(new Node(
            "listener:{$listener}", NodeType::Listener, $this->short($listener),
            $found['file'] ?? null, $found === null ? null : $found['node']->name->getStartLine(),
            QueueMeta::of($this->walker->kinds, $this->walker->locator, $listener), Confidence::Certain, [$evidence],
        ));
        $this->event($event, $evidence);
        $this->graph->addEdge(new Edge("listener:{$listener}", "event:{$event}", EdgeType::Listens, Confidence::Certain, [$evidence], ['method' => $method, 'via' => $via]));
        $this->queue += $this->walker->emit("listener:{$listener}", $method, $this->walker->analyzer->method($listener, $method));
    }

    private function event(string $event, Evidence $evidence): void
    {
        $found = $this->walker->locator->declaration($event);
        $broadcasts = $this->walker->kinds->implements($event, 'Illuminate\Contracts\Broadcasting\ShouldBroadcast', 'Illuminate\Contracts\Broadcasting\ShouldBroadcastNow');
        $this->graph->addNode(new Node(
            "event:{$event}", NodeType::Event, $this->short($event),
            $found['file'] ?? null, $found === null ? null : $found['node']->name->getStartLine(),
            $broadcasts ? ['broadcasts' => true] : [], Confidence::Certain, [$evidence],
        ));
    }

    /** A class name; a wildcard or a plain string event names no class. */
    private function eventName(?Expr $expr): ?string
    {
        if ($expr instanceof Scalar\String_) {
            return str_contains($expr->value, '\\') && ! str_contains($expr->value, '*') ? ltrim($expr->value, '\\') : null;
        }

        return ClassKinds::classConstant($expr);
    }

    /** `X::class`, `[X::class, 'method']` or `'X@method'`. @return array{0: string|null, 1: string} */
    private function listenerName(Expr $expr): array
    {
        $name = $method = null;
        if ($expr instanceof Expr\Array_ && count($expr->items) === 2) {
            $name = ClassKinds::classConstant($expr->items[0]->value);
            $method = $expr->items[1]->value instanceof Scalar\String_ ? $expr->items[1]->value->value : null;
            $name = $method === null ? null : $name;
        } elseif ($expr instanceof Scalar\String_) {
            [$name, $method] = explode('@', ltrim($expr->value, '\\'), 2) + [1 => null];
        } else {
            $name = ClassKinds::classConstant($expr);
        }

        return [$name, $method ?? ($name === null ? 'handle' : $this->handler($name))];
    }

    private function handler(string $class): string
    {
        return $this->walker->analyzer->find($class, 'handle') === null && $this->walker->analyzer->find($class, '__invoke') !== null
            ? '__invoke' : 'handle';
    }

    /**
     * The classes the first parameter accepts.
     *
     * @param  array<Ast\Param>  $params
     * @return list<string>
     */
    private function hinted(array $params): array
    {
        $type = $params === [] ? null : $params[0]->type;
        $types = $type instanceof Ast\UnionType ? $type->types : [$type];

        return array_values(array_filter(array_map($this->walker->analyzer->typeName(...), $types)));
    }

    private function short(string $class): string
    {
        return substr(strrchr('\\'.$class, '\\'), 1);
    }
}
