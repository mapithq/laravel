<?php

namespace AbdullahDheir\Mapit\Livewire;

use AbdullahDheir\Mapit\Controllers\ChainWalker;
use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;
use PhpParser\Node\FunctionLike;

/**
 * What a component runs on the server when the browser asks it to: one of its methods,
 * or a closure written inside a class. Either becomes a `controller_action` whose body
 * is followed like a controller's. Nothing here is specific to one UI library.
 */
final class ComponentActions
{
    /** @var array<string, array{0: string, 1: string}> service methods still to follow */
    private array $queue = [];

    public function __construct(private readonly ChainWalker $walker) {}

    /** @param  array<string, mixed>  $meta */
    public function closure(string $class, FunctionLike $closure, string $file, string $label, array $meta = []): string
    {
        $line = $closure->getStartLine();
        $id = "controller_action:closure@{$file}:{$line}";
        $this->walker->graphNode(new Node($id, NodeType::ControllerAction, $label, $file, $line, ['closure' => true, 'class' => $class] + $meta, Confidence::Certain, [$this->walker->evidence($file, $line)]));
        $this->queue += $this->walker->emit($id, null, $this->walker->analyzer->closure($closure, $file, $class));

        return $id;
    }

    /** A method the app declares; null when it does not. */
    public function method(string $class, string $method): ?string
    {
        $found = $this->walker->analyzer->find($class, $method);
        if ($found === null) {
            return null;
        }
        $id = $this->action($class, $method, $found['file'], $found['node']->name->getStartLine());
        $this->body($id, $method, $class, $method);

        return $id;
    }

    /** The node for `$class@$method`, which a package may declare: `$file` is then where the app relies on it. */
    public function action(string $class, string $method, string $file, int $line): string
    {
        $id = "controller_action:{$class}@{$method}";
        $label = substr(strrchr('\\'.$class, '\\'), 1)."@{$method}";
        $this->walker->graphNode(new Node($id, NodeType::ControllerAction, $label, $file, $line, ['class' => $class, 'method' => $method], Confidence::Certain, [$this->walker->evidence($file, $line)]));

        return $id;
    }

    /** Attributes what `$class::$method` does to the action `$id`, as if it ran as `$as`. */
    public function body(string $id, string $as, string $class, string $method): void
    {
        $this->queue += $this->walker->emit($id, $as, $this->walker->analyzer->method($class, $method));
    }

    /** Call once, after every action: follows the services they reached. */
    public function follow(): void
    {
        $this->walker->follow($this->queue);
        $this->queue = [];
    }
}
