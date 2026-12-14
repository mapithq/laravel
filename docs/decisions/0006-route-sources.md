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
2. **The router does not know where a route was declared**, so Reflection for the route's evidence is only possible for the *action*. In runtime
   mode the static reader still runs, and its definition file and line are matched by
   route id. Reflection supplies the action's file and line and the closure's location.
   A runtime route with no static match is a reference (`file: null`) with the action
   location as evidence, and is dropped only when it has no location at all.
3. **Package and framework routes are kept, marked, and not analysed** (revised: they
   were skipped at first). The app's UI points at them (`route('login')` from Fortify or
   Breeze), so dropping them would later report false broken links. A runtime route with no
   static match whose action file is outside the app becomes a `route` node with
   `meta.vendor: true` and `meta.package: "<vendor>/<package>"`, resolved from the action's
   path under `vendor/<vendor>/<package>/` (an absolute path outside the app and outside
   `vendor/` has `vendor: true` and no package). Its `controller_action` is a node with
   the same meta and no file or line, so edges stay valid but later extractors have
   nothing to open; its evidence is the action's location in `vendor/`. Middleware edges
   are kept. Static mode cannot see package routes; only the booted router can.
4. **Never `getController()` or `gatherMiddleware()`**: both can instantiate classes
   and run user code. Only the assigned middleware (`Route::middleware()` minus
   `excludedMiddleware()`) is read; a name registered as a router middleware group
   becomes `middleware:group:<name>`.
5. **Static entry points.** `bootstrap/app.php` `withRouting(web:, api:, apiPrefix:)` names the
   files and their groups; evidence for `middleware:group:web` is that argument's line.
   Without it (Laravel 10 and older) `routes/web.php` and `routes/api.php` are assumed
   and their group edges are `inferred`. `then:`, `using:` and the route calls of a
   `RouteServiceProvider` are also read, and a provider with route calls replaces the
   convention (ADR 0034).
6. **Static reading rules.** Chains are flattened into calls; every call except the
   terminal one (`get`, `post`, `put`, `patch`, `delete`, `options`, `any`, `match`,
   `resource`, `apiResource`, `group`) is an attribute (`prefix`, `name`/`as`, `middleware`,
   `withoutMiddleware`, `domain`, `controller`, `namespace`). Closure and array-form groups,
   `Route::controller()`, `require`/`include` and `base_path()` group files are followed.
   A route is named only if its own chain names it (a bare group prefix is not a name).
   A `'Controller@method'` string with no namespace is resolved to
   `App\Http\Controllers\` and the `handled_by` edge is `inferred`.
   `resources()` / `apiResources()` (with `only` / `except` / `names` / `parameters` options),
   `singleton()` / `apiSingleton()` (with `creatable()` / `destroyable()`) share the resource
   expansion; every route they produce is defined on the call's line.
7. **`Route::view()` and `Route::redirect()` / `permanentRedirect()` work in both modes**
   (`RouteAction` kinds `view` and `redirect`; the runtime reads them from the
   `ViewController` / `RedirectController` defaults).
   - `Route::view`: a `GET` route, **no `controller_action`**. It `renders` a
     `page:<view name>`, a reference node (`file: null`) that `BladeExtractor` defines later.
     `meta.view` holds the name. Schema ids use the view name (`page:welcome`), not a `view:` prefix.
   - `Route::redirect`: registered for every verb, so the id lists them all. `meta.redirect`
     and `meta.status` (302, or 301 for `permanentRedirect`) are kept. It `navigates_to` the
     route serving the destination path (`meta.via: redirect`): `certain` for one match,
     `inferred` when several routes serve it, and `inferred` to a placeholder
     `route:?:<path>` (`meta.unresolved`) when none does. A full URL gets no edge.
   - This needs `navigates_to` to accept a `route` source: the catalogue (schema section 8)
     is widened. Per schema section 13 that is additive and needs no `schema_version` bump.
8. **The verbs of `Route::any()` / `Route::redirect()` come from the installed Laravel.**
   Newer releases add `QUERY` to `Router::$verbs`, and the verbs are part of the route id, so
   a hard-coded list made the runtime and static ids disagree and the match fail. The runtime
   reader passes its own `Router::$verbs`; static mode parses
   `vendor/laravel/framework/.../Router.php` when the app has it, else the classic seven.
   Consequence: ids of `any` and redirect routes differ between Laravel versions.
9. **Helpers live in `src/Routes/`**, not `src/Extractors/`, because every class in
   `Extractors` must implement `Extractor` (arch test). `ClassLocator` finds an action's
   declaring file and line through the app's PSR-4 map, following `extends` for
   inherited methods; nothing is autoloaded.
10. **Ids and evidence.** `route:<METHODS>:<domain?><uri>` per schema section 6; closures
   are `controller_action:closure@<file>:<line>`; middleware nodes have no file or line,
   their evidence is where they are applied.

## Alternatives considered

- **Runtime only.** Exact, but it breaks fixture tests and any app that cannot boot.
- **Static only.** Matches ADR 0001's default, but misses package-registered routes,
  `then:` callbacks and anything built in a loop.
- **`php artisan route:list --json` in a subprocess.** Slower, loses closure and
  middleware group detail, and still has no definition line.

## Consequences

- Static mode skips what it cannot read: dynamic URIs and verbs, `Route::fallback`, routes
  built in loops. (`withRouting(then:)`, `using:` and `RouteServiceProvider` are read since ADR 0034.)
- A runtime route with no static match and no action location (a `Route::view` or
  `Route::redirect` registered by a package) is dropped: there is nothing to cite as evidence.
- Runtime mode reports a route's group middleware by name only; where it was applied
  comes from the static match, or the route's definition line when there is none.
- Vendor routes are only visible in runtime mode, and `meta.package` is derived from the path, not read from `composer.json`.
- `RouteExtractor` is not wired into `ScanCommand` yet (still a stub).

## Update

The fallback is not silent: the graph records `metadata.scan_mode` and
`metadata.fallback_reason`, and `mapit:scan` warns in static mode.
