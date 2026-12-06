# 0006. Route sources: the booted router first, the AST as fallback

- Status: Accepted
- Date: 2026-12-06
- Builds on: [ADR 0001](0001-static-analysis-first.md), [ADR 0003](0003-graph-data-layer.md), [ADR 0005](0005-extractor-foundation.md)

## Context

Route registration is the most dynamic part of a Laravel app: groups, resources,
`require`d files, packages and service providers all add routes. Parsing
`routes/*.php` reproduces the common cases but can never be exact. ADR 0001 allowed
one read-only runtime exception for this reason (`route:list --json`). The extractor
also has to work on fixture apps that cannot boot, and when a real app fails to boot.

## Decision

1. **Two sources, one output.** Both produce the same `RouteDefinition` value, so
   the graph does not depend on which one ran.
   - **Runtime (primary):** when `mapit:scan` runs inside the app, `RuntimeRouteReader`
     reads `Router::getRoutes()`: exact methods, URI, name, domain, middleware and action.
     This is the same read-only exception as ADR 0001, taken in-process instead of
     through `route:list`: no HTTP request, no DB, no controller instantiation.
   - **Static (fallback):** `StaticRouteReader` parses `routes/*.php` with php-parser.
   Runtime is used when a reader is passed to `RouteExtractor`
   (`RouteExtractor::forApplication($app)`); any failure falls back to static.
2. **The router does not know where a route was declared**, so the brief's plan to use
   Reflection for the route's evidence is only possible for the *action*. In runtime
   mode the static reader still runs, and its definition file and line are matched by
   route id. Reflection supplies the action's file and line and the closure's location.
   A runtime route with no static match is kept only when its action lives in the app;
   its route node is then a reference (`file: null`) with the action location as evidence.
3. **Package and framework routes are skipped** (`/up`, Livewire, Sanctum ...): no static
   match and an action outside the app or under `vendor/`. This mirrors `ProjectFiles`
   ignoring `vendor/`, and keeps the map to the user's own app. Cost: an app-level
   `Route::view()` is dropped in runtime mode, because its action is a framework class
   and the static reader skips `Route::view` too (see Consequences).
4. **Never `getController()` or `gatherMiddleware()`**: both can instantiate classes
   and run user code. Only the assigned middleware (`Route::middleware()` minus
   `excludedMiddleware()`) is read; a name registered as a router middleware group
   becomes `middleware:group:<name>`.
5. **Static entry points.** `bootstrap/app.php` `withRouting(web:, api:, apiPrefix:)` names the
   files and their groups; evidence for `middleware:group:web` is that argument's line.
   Without it (Laravel 10 and older) `routes/web.php` and `routes/api.php` are assumed
   and their group edges are `inferred`.
6. **Static reading rules.** Chains are flattened into calls; every call except the
   terminal one (`get`, `post`, `put`, `patch`, `delete`, `options`, `any`, `match`,
   `resource`, `apiResource`, `group`) is an attribute (`prefix`, `name`/`as`, `middleware`,
   `withoutMiddleware`, `domain`, `controller`, `namespace`). Closure and array-form groups,
   `Route::controller()`, `require`/`include` and `base_path()` group files are followed.
   A route is named only if its own chain names it (a bare group prefix is not a name).
   A `'Controller@method'` string with no namespace is resolved to
   `App\Http\Controllers\` and the `handled_by` edge is `inferred`.
7. **Helpers live in `src/Routes/`**, not `src/Extractors/`, because every class in
   `Extractors` must implement `Extractor` (arch test). `ClassLocator` finds an action's
   declaring file and line through the app's PSR-4 map, following `extends` for
   inherited methods; nothing is autoloaded.
8. **Ids and evidence.** `route:<METHODS>:<domain?><uri>` per schema section 6; closures
   are `controller_action:closure@<file>:<line>`; middleware nodes have no file or line,
   their evidence is where they are applied.

## Alternatives considered

- **Runtime only.** Exact, but it breaks fixture tests and any app that cannot boot.
- **Static only.** Matches ADR 0001's default, but misses package-registered routes,
  `then:` callbacks and anything built in a loop.
- **`php artisan route:list --json` in a subprocess.** Slower, loses closure and
  middleware group detail, and still has no definition line.

## Consequences

- Static mode skips what it cannot read: dynamic URIs, variable verbs, `Route::view`,
  `Route::redirect`, `Route::fallback`, `Route::singleton`, `apiResources()`, and routes added in
  `withRouting(then:)`. Follow-ups, each needing its own fixture lines.
- Runtime mode reports a route's group middleware by name only; where it was applied
  comes from the static match, or the route's definition line when there is none.
- `RouteExtractor` is not wired into `ScanCommand` yet (still a stub).
