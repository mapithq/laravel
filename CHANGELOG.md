# Changelog

All notable changes to `mapit` will be documented in this file.

## Unreleased

### Added
- `php artisan mapit:impact {target}` and a "What depends on this?" button in the viewer: walks the graph backwards from a class, `Class@method`, model, table, route name or file and lists the affected pages and their elements, routes no page links to, and background tasks, each with the chain to the target. Method-aware; `--json` and `--certain` options (ADR 0033).
- `php artisan mapit:doctor` and a Problems tab in the viewer: links and forms naming a route that does not exist (high), forms without `@csrf`, a route without the access middleware all its controller's other routes have, missing views and route names, models without a migration (medium), and routes nothing links to, controller methods no route calls, tables no model uses, run-time route names (low). Each has a severity, message, `file:line` and suggested fix, in `metadata.problems`. The command exits 1 when a problem is high severity, for CI; `--json` and `--severity=` filter the output (ADR 0032).
- A Blade form that posts without `@csrf`, a `_token` input or `csrf_field()` carries `meta.csrf: false`.

### Fixed
- A class whose name ends in `Policy` (such as an `ActivateFeePolicy` action) was never a service, so calls to it were dropped. Only classes in a `Policies` namespace or registered as a policy are excluded now.
- Full-page Livewire components, Filament pages included, were reported as `livewire/livewire` package routes. Their routes now render the app's own component page (ADR 0023).

### Changed
- Viewer: the tree lists screens under Pages and puts layouts and components in a closed "Layouts & components" group; a layout or component shared by three or more pages is not fanned out in the graph and shows `shared by N pages`; the graph note points to Trace (ADR 0031).
- Viewer: the unresolved list says in a sentence what was not found (`route('a.b')` has no route with this name, a route name built at run time, a missing view) and links each place in your editor. `metadata.unresolved` gains `target`, the name, URI, action or view that was looked for (ADR 0030).

- Viewer, plain words: edge types read as phrases (`protected by`, `stored in`, `policy for`), meta fields as names (`Front end`, `Shown when`) with internal fields under "Advanced", the raw node id under "Technical id", middleware shown once (a middleware lists the routes it protects in a closed section), and clearer wording for shared nodes, "Draw all N anyway" and "View as (estimate)", which now says how many nodes it dims.
- A `ui_element` whose text is a translation call or key (`$t`, `t`, `__`, `trans`, `@lang`) shows the text from the app's language files (`lang/`, `resources/lang/`, client locale JSON), the key in `meta.label_key`; code the scanner cannot evaluate is named by kind and place (`meta.label_expr`). The viewer explains Trace and searches by key (ADR 0029).
- A script route name is first looked up in the app's own alias map (a literal PHP array of short names to route names), so `route('company.dashboard')` reaches `web.company.dashboard` even when an `api.` route ends alike; the edge is `inferred`, `resolved_by: alias` (ADR 0028).
- The package moved to the `mapithq` organization and is now `mapithq/laravel`; issue templates come from the organization.

### Added
- Inertia, server side: `Inertia::render()`, `inertia()` and `Route::inertia()` give `page:inertia::<Name>` nodes with the literal prop keys and how each loads, defined at the component file found through the app's own page resolver (or `resources/js/Pages/`); `Inertia::location(route())` is a `navigates_to` edge, and the props `HandleInertiaRequests::share()` adds are on its middleware node (ADR 0025). Runs only when `inertiajs/inertia-laravel` is required.
- Inertia, URLs and components: Ziggy `route('name')` and Wayfinder `actions/` and `routes/` imports (also spread `.form()`) resolve to routes; imported components and layouts become `page:inertia::@/...` nodes with `includes` edges and own their links; a script route name may match the one route whose name ends with it (`inferred`, ADR 0027).
- Viewer: an Inertia page shows its client framework (Vue 3, React, Svelte) as a badge, and a page node that is really a layout or component says so; Trace from an Inertia button or page follows its `includes` into layouts and components.
- Inertia, Vue client: links (`<Link>`, `<inertia-link>`), forms (`<Form>`, `<form @submit>` with `useForm`) and buttons whose handler calls `router`, `Inertia` or `$inertia` are `ui_element` nodes of their page, with `contains`, `navigates_to` / `submits_to` and, from `v-if` on a shared `can()` prop, `authorized_by` edges. A literal URL is certain; a template-string URL is `inferred` when exactly one route fits, else no edge. Read by a PHP scanner, no Node needed (ADR 0026).
- Inertia, React client: the same elements for `.jsx` / `.tsx` pages (`<Link>`, `<Form>`, `<form onSubmit>`, `<button onClick>`, `router`, `useForm` forms and verbs), with `{cond && (` conditions as `visible_if` and `authorized_by` through `share()`'s `can()`.
- Inertia, Svelte client: `.svelte` pages (Svelte 4 and 5) give the same elements: `<Link>`, `<Form>`, `<a use:inertia>`, and forms and buttons whose `on:click` / `onclick` / `on:submit` / `onsubmit` handler calls `router` or a `useForm` form, with `{#if}` blocks as `visible_if` and `authorized_by`.
- Filament 3+ panels: resources and their models, pages with their generated routes, actions and what their closures do, the save of create and edit pages, and policy checks (ADR 0024). New node types `panel`, `resource`; new edges `registers`, `manages`, `triggers`.
- Calls on an interface are followed to its implementations, from the service providers' bindings or the classes that declare it; more than one possible class is `inferred` (ADR 0022).
- External APIs: Guzzle clients, Stripe, Twilio, AWS SDK clients and S3 disks are detected, base URLs are followed through variables, properties and factory methods, and each node lists who uses it and its `config/services.php` keys (ADR 0021). `env()` values are never read.
- `composer docs:reference` exports node types, edge types, CLI options and the schema version to `docs/reference/*.json` for the docs site (ADR 0020).
- Events and listeners, jobs, notifications, mailables and scheduled tasks are mapped (ADR 0019); new node types `notification`, `mailable`, `command`, `scheduler` and edge `schedules`.
- Spatie Blade directives (`@role`, `@hasanyrole`, `@haspermission`, …) put a requirement on the elements and includes inside them, and "View as" applies it (ADR 0018).
- Viewer: "View as role" dims what a role cannot reach, and details show a route's access rules and a policy's abilities (ADR 0017).
- `PolicyExtractor` (ADR 0016): policies list their abilities and `governs` their model (new edge type).
- Routes record the roles and abilities their middleware demands (`can:`, spatie `role` / `permission`; ADR 0015), and `can:` links to the model's policy.
- Middleware aliases and groups are resolved to classes (ADR 0014); `middleware` nodes carry `class`, `via` and group `members`.

### Changed
- `config('services.<name>.…')` targets are now `external_api:service:<name>` (was `external_api:config:<key>`).
- Viewer: middleware shows as badges on the nodes it protects instead of as graph neighbors; a node with more than 40 direct neighbors is shown as a grouped, searchable list with "Draw anyway".

### Fixed
- A `href` / `action` written as a ternary, such as create-or-update forms, had no edge: the routes named in its branches are now linked as `inferred`.

### Fixed
- `mapit:scan` ran out of memory on mid-sized apps: every extractor kept its own copy of every parsed file. Parsed files are now shared and bounded.

### Fixed
- `mapit:scan` showed a stack trace when `--output` was a directory or could not be written; it now prints one error line and exits with a failure.
- `storage/mapit/` was not ignored by git: `mapit:scan` now writes a `.gitignore` there (Laravel does not). Files already tracked stay tracked.

### Added
- Interactive viewer (ADR 0013): `mapit:scan` writes a self-contained `index.html` next to `graph.json` (tree, neighborhood graph, details with editor links, search, filters, trace), with Cytoscape.js 3.35.0 inlined; `--open` opens it.
- `metadata.scan_mode` and `metadata.fallback_reason`; `mapit:scan` warns when routes were read statically.
- Full URLs on the app's own host (`APP_URL`) are matched to routes like paths.
- `BladeExtractor` (ADR 0012): a `page` per view, links, forms and buttons as `ui_element`s with labels and exact lines, `includes`, `@can` / `@auth` guards and Livewire actions; new `blade` and `components` fixtures. Class components are followed through `render()`.
- `protected_by` now also accepts a `ui_element` source (additive, no schema bump).
- The resolver matches URI placeholders by HTTP method and `action()` targets by handler.
- `nikic/php-parser` ^5.10 dependency for PHP AST analysis.
- Folder layout from CLAUDE.md (`Graph`, `Detect`, `Extractors`, `Resolve`, `Cache`, `Output`, `resources/viewer`, `tests/Fixtures/apps`).
- `mapit:scan` command stub (`--json`, `--open`); no extraction yet.
- `docs/ARCHITECTURE.md` and ADR 0001 (static analysis first).
- Arch test guarding against database access from package code.
- Graph schema v1 (`docs/graph-schema.md`) and ADR 0002: node/edge shape, ID rules, merging, versioning.
- Edge types `contains`, `renders` and `includes`.
- Graph data layer: `Node`, `Edge`, `Evidence` value objects, `NodeType` / `EdgeType` / `Confidence` enums, and `Graph`, which merges duplicate nodes and edges as they are added.
- `Output\JsonWriter`: deterministic, pretty-printed `graph.json` (sorted by id), verified against the example in the schema doc.
- `shop` fixture app (`tests/Fixtures/apps/shop`) with `EXPECTED.md`, the hand-written ground truth (44 nodes, 58 edges, plus what must not be emitted) that extractors are scored against; ADR 0004.
- `pint.json` excluding `tests/Fixtures`, and fixtures excluded from the classmap.
- `Detect\StackDetector` and `Stack`: detects Laravel version, Livewire, Filament, Inertia, Vue, React and the frontend tool (Vite / Mix / Webpack) from `composer.json`, `composer.lock` and `package.json`; never throws on missing or malformed manifests.
- `Support\ProjectFiles`: lists routes, app, migration and Blade files with a fixed ignore list (`vendor`, `node_modules`, `storage`, `.git`), sorted, without following symlinks.
- `Support\PhpParserFactory`: shared php-parser with `NameResolver` (fully qualified names) that collects syntax errors instead of throwing.
- `Extractors\Extractor` interface (`supports(Stack)`, `extract(ProjectFiles, Graph)`) and arch tests for the new namespaces.
- `package.json` in the `shop` fixture and manifest-only stack fixtures in `tests/Fixtures/stacks`.
- ADR 0005 (extractor foundation).
- `RouteExtractor` (ADR 0006): routes, controller actions (closures included) and middleware from the booted router, with a static AST fallback (groups, resources, `match`/`any`, `Controller@method`, `require`d route files); scored against `shop` and the new `routing` fixture.
- `RouteExtractor`: `Route::view` (route `renders` a `page:` reference, no controller), `Route::redirect` / `permanentRedirect` (route `navigates_to` its target route, `inferred` placeholder when unresolved), `Route::singleton` / `apiSingleton`, `resources` / `apiResources`, in both modes.
- `RouteExtractor`: package and framework routes are kept as `route` nodes with `meta.vendor` and `meta.package` instead of being dropped.
- `navigates_to` now also accepts a `route` source (additive, no schema bump).
- `RouteExtractor`: the verbs of `Route::any` come from the installed Laravel (`Router::$verbs`), so static and runtime route ids match on versions that add `QUERY`.
- `ControllerExtractor` (ADR 0007): validation, service calls (3 levels deep), Eloquent reads and writes, views, redirects, policies, events, jobs and external HTTP calls; new `controllers` fixture.
- `FormRequestExtractor` (ADR 0008): fields, validation rules and the `authorize()` outcome in `form_request` node meta; new `requests` fixture.
- `ModelExtractor` (ADR 0009): model tables, `fillable` / `guarded` / `casts`, `maps_to_table` and `relates_to` edges; new `models` fixture. `relates_to` edge ids now end in `#<relation name>`.
- `MigrationExtractor` (ADR 0010): tables, columns and foreign keys replayed in filename order; new `migrations` fixture.
- Edge type `references` (table → table), additive, no schema bump.
- `Resolve\Resolver`: links route names, view names and class names after extraction, removes dangling edges and lists what it could not link in `metadata.unresolved` (ADR 0011).
- `Scanner` and a working `mapit:scan` (`--json` prints stats, `--output=` sets the graph path). The stub's `--open` is gone until the HTML viewer exists.
- End-to-end accuracy test against `shop`, with precision and recall per type in `docs/accuracy.md`.

### Fixed
- `ControllerExtractor`: `$action(...)` on an injected invokable class is now a `calls` edge to its `__invoke`.
- `ModelExtractor` / `ClassKinds`: models that extend `Illuminate\Notifications\DatabaseNotification` are now `model` nodes mapped to `notifications`.
- `docs/known-issues.md`: gaps found on a real app, deferred to P12 / v0.2.

### Changed
- Namespace is now `AbdullahDheir\Mapit`.
- Supported versions: PHP 8.3+, Laravel 11–13.

### Removed
- PHPStan / Larastan tooling, config, baseline and CI workflow.
- Skeleton config file, migration stub, model factory, facade, views and example command (not needed by a zero-config, static-only tool).
