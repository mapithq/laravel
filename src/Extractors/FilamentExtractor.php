<?php

namespace AbdullahDheir\Mapit\Extractors;

use AbdullahDheir\Mapit\Controllers\ChainWalker;
use AbdullahDheir\Mapit\Detect\Stack;
use AbdullahDheir\Mapit\Filament\FilamentAction;
use AbdullahDheir\Mapit\Filament\PanelReader;
use AbdullahDheir\Mapit\Filament\ResourceReader;
use AbdullahDheir\Mapit\Filament\SchemaReader;
use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Evidence;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Livewire\ComponentActions;
use AbdullahDheir\Mapit\Routes\MiddlewareUse;
use AbdullahDheir\Mapit\Routes\RouteDefinition;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use Illuminate\Support\Str;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;

/**
 * Filament 3+ panels (ADR 0024): resources, their pages and generated routes, the
 * actions on them, the default save of create and edit pages, and who may do what.
 *
 * Nodes: `panel`, `resource`, `route`, `page`, `ui_element`, `controller_action`,
 * `middleware`; `model`, `policy`, `service` (references or reached).
 * Edges: `registers`, `manages`, `renders`, `protected_by`, `contains`, `triggers`,
 * `navigates_to`, `authorized_by`, and what an action's code does.
 */
final class FilamentExtractor implements Extractor
{
    private const NAME = 'FilamentExtractor';

    private const KINDS = [
        'ListRecords' => 'list', 'CreateRecord' => 'create', 'EditRecord' => 'edit',
        'ViewRecord' => 'view', 'ManageRecords' => 'manage',
    ];

    /** The ability Filament checks to open a page, by `getPages()` key. */
    private const PAGE_ABILITIES = ['index' => 'viewAny', 'create' => 'create', 'edit' => 'update', 'view' => 'view'];

    private const ACTION_ABILITIES = [
        'CreateAction' => 'create', 'EditAction' => 'update', 'ViewAction' => 'view', 'DeleteAction' => 'delete',
        'DeleteBulkAction' => 'deleteAny', 'RestoreAction' => 'restore', 'ForceDeleteAction' => 'forceDelete',
    ];

    private const NAVIGATES = ['CreateAction' => 'create', 'EditAction' => 'edit', 'ViewAction' => 'view'];

    private Graph $graph;

    private ChainWalker $walker;

    private ComponentActions $components;

    private ResourceReader $resources;

    private SchemaReader $schemas;

    /** @var array<string, true> resources and pages already described */
    private array $done = [];

    /** @var array<string, int> */
    private array $elements = [];

    public function supports(Stack $stack): bool
    {
        return $stack->hasFilament && ($stack->filamentMajor ?? 3) >= 3;
    }

    public function extract(ProjectFiles $files, Graph $graph): void
    {
        $this->graph = $graph;
        $this->done = $this->elements = [];
        $this->walker = new ChainWalker($files, $graph, self::NAME);
        $this->components = new ComponentActions($this->walker);
        $this->resources = new ResourceReader($this->walker->locator, $this->walker->kinds, $this->walker->analyzer);
        $this->schemas = new SchemaReader($this->walker->analyzer, $this->walker->kinds);

        foreach ((new PanelReader($files, $this->walker->kinds))->panels() as $panel) {
            $this->panel($panel);
        }
        $this->components->follow();
    }

    private function panel(array $panel): void
    {
        $id = "panel:{$panel['id']}";
        $evidence = [$this->evidence($panel['file'], $panel['line'])];
        $this->graph->addNode(new Node($id, NodeType::Panel, $panel['id'], $panel['file'], $panel['line'], array_filter([
            'path' => '/'.trim($panel['path'], '/'),
            'domain' => $panel['domain'],
            'default' => $panel['default'],
            'features' => $panel['features'],
        ]), Confidence::Certain, $evidence));

        foreach ($panel['resources'] as $class) {
            $this->resource($panel, $class);
        }
        foreach ($panel['pages'] as $class) {
            if ($class === 'Filament\\Pages\\Dashboard') {
                $this->dashboard($panel);
            } elseif (($at = $this->location($class)) !== null) {
                $slug = $this->resources->pageSlug($class);
                $page = $this->page($class, null);
                $this->edge($id, $page, EdgeType::Registers, $at['file'], $at['line']);
                $this->route($panel, $slug, "pages.{$slug}", $page, $at['file'], $at['line']);
                $this->headerActions($class, null, [], null);
            }
        }
    }

    private function resource(array $panel, string $class): void
    {
        $at = $this->location($class);
        if ($at === null) {
            return;
        }
        $id = "resource:{$class}";
        $slug = $this->resources->slug($class);
        $model = $this->resources->model($class);
        $pages = $this->resources->pages($class);
        $permissions = $this->resources->permissions($class);
        $context = ['model' => $model['class'] ?? null, 'permissions' => $permissions];
        $this->edge("panel:{$panel['id']}", $this->resourceNode($class, $at, []), EdgeType::Registers, $at['file'], $at['line']);

        // Routes are per panel; everything else about a resource is described once.
        $routes = [];
        foreach ($pages as $key => $page) {
            $pageId = $this->page($page['class'], $class);
            $this->edge($id, $pageId, EdgeType::Registers, $page['file'], $page['line']);
            $ability = self::PAGE_ABILITIES[$key] ?? null;
            $routes[$key] = $this->route(
                $panel, "{$slug}/".trim($page['path'], '/'), 'resources.'.str_replace('/', '.', $slug).".{$key}",
                $pageId, $page['file'], $page['line'],
                $ability !== null && ($permissions[$ability] ?? null) === false ? ['allowed' => false] : [],
            );
            if ($ability !== null) {
                $this->authorize($routes[$key], $context, $ability, $page['file'], $page['line']);
            }
        }
        if (isset($this->done[$id])) {
            return;
        }
        $this->done[$id] = true;

        $form = $this->schemas->read($class, 'form');
        $infolist = $this->schemas->read($class, 'infolist');
        $table = $this->schemas->read($class, 'table');
        $this->resourceNode($class, $at, array_filter([
            'slug' => $slug,
            'model' => $context['model'],
            'form_fields' => $form['fields'],
            'infolist_entries' => $infolist['entries'],
            'table_columns' => $table['columns'],
            'filters' => $table['filters'],
            'actions' => array_map(static fn (FilamentAction $a): array => ['group' => $a->group, 'name' => $a->name, 'class' => $a->type], $table['actions']),
            'permissions' => $permissions,
        ]));
        if ($model !== null) {
            $evidence = [$this->evidence($at['file'], $at['line'])];
            $this->graph->addNode(new Node("model:{$model['class']}", NodeType::Model, substr(strrchr('\\'.$model['class'], '\\'), 1), null, null, [], Confidence::Certain, $evidence));
            $this->edge($id, "model:{$model['class']}", EdgeType::Manages, $at['file'], $at['line'], array_filter(['via' => $model['via']]));
        }

        // Table actions are shown on the list page.
        if (isset($pages['index'])) {
            foreach ($table['actions'] as $action) {
                $this->action($pages['index']['class'], $action, $routes, $context);
            }
        }
        foreach ($pages as $page) {
            $this->headerActions($page['class'], $context, $routes, $form['fields']);
        }
    }

    private function resourceNode(string $class, array $at, array $meta): string
    {
        $this->graph->addNode(new Node(
            "resource:{$class}", NodeType::Resource, substr(strrchr('\\'.$class, '\\'), 1),
            $at['file'], $at['line'], $meta, Confidence::Certain, [$this->evidence($at['file'], $at['line'])],
        ));

        return "resource:{$class}";
    }

    /** A Filament page is a Livewire component, so it has that page's id. */
    private function page(string $class, ?string $resource): string
    {
        $id = "page:livewire::{$class}";
        $at = $this->location($class);
        if ($at === null) {
            return $id;
        }
        $parent = $this->walker->kinds->externalParent($class) ?? '';
        $kind = self::KINDS[substr(strrchr('\\'.$parent, '\\'), 1)] ?? 'custom';
        $this->graph->addNode(new Node(
            $id, NodeType::Page, substr(strrchr('\\'.$class, '\\'), 1), $at['file'], $at['line'],
            ['livewire' => true, 'class' => $class, 'filament' => array_filter(['kind' => $kind, 'resource' => $resource])],
            Confidence::Certain, [$this->evidence($at['file'], $at['line'])],
        ));

        return $id;
    }

    private function dashboard(array $panel): void
    {
        $class = 'Filament\\Pages\\Dashboard';
        $page = "page:livewire::{$class}";
        $evidence = [$this->evidence($panel['file'], $panel['line'])];
        $this->graph->addNode(new Node($page, NodeType::Page, 'Dashboard', null, null, ['livewire' => true, 'class' => $class, 'vendor' => true, 'package' => 'filament/filament'], Confidence::Certain, $evidence));
        $this->edge("panel:{$panel['id']}", $page, EdgeType::Registers, $panel['file'], $panel['line']);
        $this->route($panel, '', 'pages.dashboard', $page, $panel['file'], $panel['line']);
    }

    /** The route Filament generates, with the id and name the router would give it. */
    private function route(array $panel, string $path, string $name, string $page, string $file, int $line, array $meta = []): string
    {
        $uri = RouteDefinition::normalizeUri(trim($panel['path'], '/').'/'.trim($path, '/'));
        $id = 'route:GET:'.($panel['domain'] ?? '').$uri;
        $evidence = $this->evidence($file, $line);
        $this->graph->addNode(new Node($id, NodeType::Route, "GET {$uri}", $file, $line, array_filter([
            'methods' => ['GET'],
            'uri' => $uri,
            'name' => "filament.{$panel['id']}.{$name}",
            'domain' => $panel['domain'],
        ]) + $meta, Confidence::Certain, [$evidence]));
        $this->graph->addEdge(new Edge($id, $page, EdgeType::Renders, Confidence::Certain, [$evidence], ['via' => 'livewire']));

        $middleware = [['name' => "Filament\\Http\\Middleware\\SetUpPanel:{$panel['id']}", 'line' => $panel['line']], ...$panel['middleware']];
        foreach ($middleware as $position => $entry) {
            $at = $this->evidence($panel['file'], $entry['line']);
            $use = MiddlewareUse::fromName($entry['name'], $panel['file'], $entry['line'], '');
            $label = substr($use->id, strlen('middleware:'));
            $this->graph->addNode(new Node($use->id, NodeType::Middleware, $label, null, null, str_contains($label, '\\') ? ['class' => $label, 'via' => 'fqcn'] : [], Confidence::Certain, [$at]));
            $this->graph->addEdge(new Edge($id, $use->id, EdgeType::ProtectedBy, Confidence::Certain, [$at], ['parameters' => $use->parameters, 'position' => $position]));
        }

        return $id;
    }

    /**
     * A page's own actions, and the save form of a create or edit page.
     *
     * @param  array{model: ?string, permissions: array}|null  $context  of the page's resource
     * @param  array<string, string>  $routes  the resource's route ids by page key
     * @param  list<string>|null  $fields
     */
    private function headerActions(string $class, ?array $context, array $routes, ?array $fields): void
    {
        $at = $this->location($class);
        if ($at === null || isset($this->done["actions:{$class}"])) {
            return;
        }
        $this->done["actions:{$class}"] = true;

        foreach ($this->schemas->read($class, 'getHeaderActions', 'header')['actions'] as $action) {
            $this->action($class, $action, $routes, $context);
        }

        $parent = substr(strrchr('\\'.($this->walker->kinds->externalParent($class) ?? ''), '\\'), 1);
        match ($parent) {
            'CreateRecord' => $this->save($class, 'create', 'Create', 'handleRecordCreation', 'create', $context, $fields ?? [], $at),
            'EditRecord' => $this->save($class, 'save', 'Save changes', 'handleRecordUpdate', 'update', $context, $fields ?? [], $at),
            default => null,
        };
    }

    private function save(string $page, string $method, string $label, string $handler, string $write, ?array $context, array $fields, array $at): void
    {
        $element = $this->element($page, 'form', $method, $label, array_filter(['fields' => $fields]), $at['file'], $at['line']);
        $action = $this->components->action($page, $method, $at['file'], $at['line']);
        $this->edge($element, $action, EdgeType::Triggers, $at['file'], $at['line']);

        $override = $this->walker->analyzer->find($page, $handler);
        if ($override !== null) {
            $this->components->body($action, $method, $page, $handler);
            if (! $this->callsParent($override['node'], $handler)) {
                return;
            }
        }
        // Filament's own handler writes the resource's model; nothing in the app says so.
        $model = $context['model'] ?? null;
        if ($model !== null) {
            $evidence = [$this->evidence($at['file'], $at['line'])];
            $this->graph->addNode(new Node("model:{$model}", NodeType::Model, substr(strrchr('\\'.$model, '\\'), 1), null, null, [], Confidence::Certain, $evidence));
            $this->graph->addEdge(new Edge($action, "model:{$model}", EdgeType::Writes, Confidence::Certain, $evidence, ['method' => $write, 'from_method' => $method, 'via' => 'convention']));
        }
    }

    private function callsParent(FunctionLike $function, string $method): bool
    {
        return (new NodeFinder)->findFirst($function->getStmts() ?? [], static fn ($n): bool => $n instanceof Expr\StaticCall
            && $n->class instanceof Name && $n->class->toLowerString() === 'parent'
            && $n->name->toString() === $method) !== null;
    }

    private function action(string $page, FilamentAction $action, array $routes, ?array $context): void
    {
        $label = $action->label ?? Str::headline($action->name);
        $element = $this->element($page, 'button', $action->name, $label, array_filter([
            'filament_action' => $action->type,
            'group' => $action->group,
            'fields' => $action->fields,
        ]), $action->file, $action->line);

        $target = match (true) {
            $action->handler instanceof FunctionLike => $this->components->closure(
                $action->class, $action->handler, $action->file,
                substr(strrchr('\\'.$action->class, '\\'), 1)."::{$action->name}", ['filament_action' => $action->name],
            ),
            is_string($action->handler) => $this->components->method($page, $action->handler),
            default => null,
        };
        if ($target !== null) {
            $this->edge($element, $target, EdgeType::Triggers, $action->file, $action->line);
        }

        $destination = self::NAVIGATES[$action->type] ?? null;
        if ($action->handler === null && $destination !== null && isset($routes[$destination])) {
            $this->edge($element, $routes[$destination], EdgeType::NavigatesTo, $action->file, $action->line);
        }

        $ability = $action->ability ?? self::ACTION_ABILITIES[$action->type] ?? null;
        if ($ability !== null && $context !== null) {
            // An explicit `authorize()` replaces the resource's own `canX()`.
            $this->authorize($element, $action->ability === null ? $context : ['permissions' => []] + $context, $ability, $action->file, $action->line);
        }
    }

    /** Filament asks the model's policy, unless the resource overrides the question. */
    private function authorize(string $from, array $context, string $ability, string $file, int $line): void
    {
        if ($context['model'] === null || isset($context['permissions'][$ability])) {
            return;
        }
        $policy = $this->walker->kinds->policyFor($context['model']);
        // An ability the policy lacks is allowed by default: there is nothing to link.
        if ($policy === null || $this->walker->analyzer->find($policy['class'], $ability) === null) {
            return;
        }
        $class = $policy['class'];
        $at = $this->location($class);
        $this->graph->addNode(new Node("policy:{$class}", NodeType::Policy, substr(strrchr('\\'.$class, '\\'), 1), $at['file'] ?? null, $at['line'] ?? null, [], Confidence::Certain, [$this->evidence($file, $line)]));
        $this->edge($from, "policy:{$class}", EdgeType::AuthorizedBy, $file, $line, ['ability' => $ability, 'via' => 'filament']);
    }

    private function element(string $page, string $kind, string $name, string $label, array $meta, string $file, int $line): string
    {
        $id = "ui_element:livewire::{$page}:{$kind}:POST:{$name}";
        $count = $this->elements[$id] = ($this->elements[$id] ?? 0) + 1;
        $id .= $count > 1 ? "~{$count}" : '';

        $this->graph->addNode(new Node($id, NodeType::UiElement, $label, $file, $line, ['element' => $kind, 'page' => "livewire::{$page}"] + $meta, Confidence::Certain, [$this->evidence($file, $line)]));
        $this->edge("page:livewire::{$page}", $id, EdgeType::Contains, $file, $line);

        return $id;
    }

    /** @return array{file: string, line: int}|null */
    private function location(string $class): ?array
    {
        $found = $this->walker->locator->declaration($class);

        return $found === null ? null : ['file' => $found['file'], 'line' => $found['node']->name->getStartLine()];
    }

    private function edge(string $from, string $to, EdgeType $type, string $file, int $line, array $meta = []): void
    {
        $this->graph->addEdge(new Edge($from, $to, $type, Confidence::Certain, [$this->evidence($file, $line)], $meta));
    }

    private function evidence(string $file, int $line): Evidence
    {
        return $this->walker->evidence($file, $line);
    }
}
