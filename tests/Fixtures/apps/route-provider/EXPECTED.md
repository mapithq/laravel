# `route-provider` fixture: expected route layer (ground truth)

An invented Laravel 10 style app, `shop`, with no `bootstrap/app.php`: its routes are registered by
`app/Providers/RouteServiceProvider.php` in `boot()`, inside `$this->routes(function () { ... })`. It is the
contract for the provider part of [ADR 0034](../../../../docs/decisions/0034-domains-and-relative-links.md).
Only `RouteExtractor` output is listed.

**Written by hand** from the provider, the route files and `config/app.php`, applying Laravel's routing
rules, without looking at extractor output. Paths are relative to this folder.

Rules used:

- The provider is registered in `config/app.php`, so it is read. Because it has route calls, it replaces the
  `routes/web.php` and `routes/api.php` convention: `routes/unlisted.php` is loaded by nobody and gives no route,
  and the middleware groups come from the provider's `->middleware(...)` calls (certain), not from the
  convention (inferred).
- `Route::middleware('api')->prefix('api')->group(...)` puts `routes/api.php` under `/api`.
- `mapBetaRoutes()` is called from the `routes()` callback. It keeps a chain in a variable
  (`$beta = Route::middleware('web')->prefix('{locale}/beta');`) and assigns it again under an `if`. Mapit does not
  evaluate the condition, so the variable may hold either chain when `->group(...)` runs: `routes/beta.php` is read
  once under each, and each route has its own middleware line (the line of that chain's `->middleware(...)`).
- `prefix('{locale}/beta')` is a literal; `domain(env('REPORTS_DOMAIN'))` is written `env(REPORTS_DOMAIN)`;
  `prefix(config('shop.prefix'))` is the unreadable segment `{config(shop.prefix)}` with `uri_unreadable`
  (ADR 0034).
- `Route::view` is `GET` only and `renders` the view's `page`; a closure route is handled by
  `controller_action:closure@<file>:<line>`.
- The middleware is at position 0, applied where the provider calls `->middleware(...)`.

Unless a row says otherwise, `confidence` is `certain`.

## Nodes

### `route`

| id | meta | defined at |
|---|---|---|
| `route:GET:/login` | no domain | `routes/web.php:5` |
| `route:GET:/about` | no domain | `routes/web.php:6` |
| `route:GET:/api/status` | no domain | `routes/api.php:5` |
| `route:GET:/{locale}/beta/faq` | no domain | `routes/beta.php:5` |
| `route:GET:env(SHOP_BETA_DOMAIN)/{locale}/beta/faq` | `domain` env(SHOP_BETA_DOMAIN), `domain_source` env:SHOP_BETA_DOMAIN | `routes/beta.php:5` |
| `route:GET:env(REPORTS_DOMAIN)/reports` | `domain` env(REPORTS_DOMAIN), `domain_source` env:REPORTS_DOMAIN | `routes/reports.php:5` |
| `route:GET:/{config(shop.prefix)}/settings` | `uri_unreadable` true, `prefix_source` config:shop.prefix | `routes/account.php:5` |

## Edges

### `protected_by`

| from | to | position | evidence |
|---|---|---|---|
| `route:GET:/login` | `middleware:group:web` | 0 | `app/Providers/RouteServiceProvider.php:24` |
| `route:GET:/about` | `middleware:group:web` | 0 | `app/Providers/RouteServiceProvider.php:24` |
| `route:GET:/api/status` | `middleware:group:api` | 0 | `app/Providers/RouteServiceProvider.php:20` |
| `route:GET:/{locale}/beta/faq` | `middleware:group:web` | 0 | `app/Providers/RouteServiceProvider.php:41` |
| `route:GET:env(SHOP_BETA_DOMAIN)/{locale}/beta/faq` | `middleware:group:web` | 0 | `app/Providers/RouteServiceProvider.php:44` |
| `route:GET:env(REPORTS_DOMAIN)/reports` | `middleware:group:web` | 0 | `app/Providers/RouteServiceProvider.php:29` |
| `route:GET:/{config(shop.prefix)}/settings` | `middleware:group:web` | 0 | `app/Providers/RouteServiceProvider.php:33` |
