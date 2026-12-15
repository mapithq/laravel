# 0037. Rendered fragments, script requests and the app's own view and route helpers

Status: accepted for the part below (app helpers). The other parts of
`docs/plans/2026-12-14-rendered-view-responses.md` (fragments, script requests, service renders, viewer rules) add
their own sections here when they land.

## Context

Many apps wrap `view()` and `route()` in their own global functions:

```php
function shopView(string $view, $data = [], $mergeData = []) { return view('panel.' . $view, $data, $mergeData); }

function shopRoute($route, $parameters = [], bool $absolute = true): string {
    $route = Str::startsWith($route, panelGuard() . '.') ? str_replace(panelGuard() . '.', '', $route) : $route;
    $route = panelGuard() . '.' . $route;

    return Route::has($route) ? route($route, $parameters, $absolute) : '';
}
```

Mapit did not follow them. A controller that returns `shopView('orders.index')` had no `renders` edge, so Trace showed no
route or service for that page. A link written `{{ shopRoute('orders.update', $order) }}` had no target (`POST:?`).
Counts from one real app, read by the code of this decision in static mode (the app is not named in the repository): two `route()`
wrappers called with a literal name 1,047 times in 242 view files, and two `view()` wrappers called 60 times in classes under `app/`
(55 with a literal name).

## Decision

**What is a wrapper.** A function declared in a file that `composer.json` lists in `autoload.files` (or `autoload-dev.files`; not in
`vendor/`), found by its name, with no app-specific names. It is read, never run. Its body is plain assignments and one `return`,
and the first argument of the `view()` / `route()` call in that `return` is, in order:

- literals: a string, a zero-argument app function whose whole body is `return '<literal>';` (one level), or
  `config('key', '<literal>')` / `env('KEY', '<literal>')` (the default is the value; the function may also return that call;
  `env()` is read like `config()` because a real app used it for its prefix; the edge is `inferred` anyway);
- then the first parameter of the function, either as it is or after
  `Str::startsWith($p, P) ? str_replace(P, R, $p) : $p` (or `str_starts_with`), where `P` is also the literal prefix that is added back.

A `route()` wrapper may be `Route::has(<same name>) ? route(<name>, ...) : ''`. The parameter handed on as the second argument of
`route()` is the route's parameters. Anything else is not a wrapper: a condition, a second statement that is not an assignment,
a call on the name (`strtoupper($name)`), text after the name, `->with()` after `view()`, a function declared twice, a variadic or
by-reference first parameter. A call to such a function is left as it is today.

**The name for a call.** Only a call whose first argument is one string literal is read; any other argument leaves the call as
today (a controller gives no edge, a Blade target is dynamic). The name is computed as the code would run for that literal: with the
strip step, a name that already has the prefix keeps it once. A strip step that puts a space in the name
(`str_replace('panel.', ' ', ...)` gives `panel. orders.show`) builds a name that is computable but that no route can have: Laravel
looks route names up exactly, so the link in the app is empty (`Route::has()` is false) or `route()` throws. That is a dead link in the app,
not a gap in Mapit. No edge is drawn, and the element says `target_reason: strip_leaves_space`.

**Confidence and meta.**
- `renders` from a `view()` wrapper: `certain` when the wrapper is exactly one `return view('<literal>' . $name, ...)` or `return view($name, ...)`
  (what the code states), `inferred` for any other wrapper (a prefix from a function or from `config()`, a local assignment, the strip step).
- `navigates_to` / `submits_to` from a `route()` wrapper: always `inferred`, because the name is built by app code that may change.
  The resolver keeps it `inferred` when it finds the route by name.
- Every such edge has `meta.via: helper:<function>` (the function as declared). An edge from a ternary whose branches call wrappers also has `meta.ternary: true`.
- A wrapper that checks `Route::has($n) ? route($n) : ''` gives an empty link for a missing route, so the page still renders: its edges
  have `meta.guarded: true` and `mapit:doctor` does not report `broken_link` for them. An unguarded wrapper (`return route('panel.' . $name)`)
  throws `RouteNotFoundException` for a missing route, so its edge is reported like a literal `route()`. Doctor does not report the
  `strip_leaves_space` case (no edge); whether it should is open (answered in the amendment below).

**Ids.** A `ui_element` id contains its target, so an element that had no target (`...:POST:?`) now has the route name
(`...:POST:panel.orders.update`), as it would for a literal `route('panel.orders.update')`. A node or an edge that does not call a wrapper keeps its id. `schema_version`
stays 1.

## Decisions of the owner (2026-12-14)

- `env('KEY', '<literal>')` is a prefix source like `config('key', '<literal>')`; the edges stay `inferred`.
- A `ui_element` id carries the route name a wrapper builds, as for a literal `route()`. An element that calls no wrapper keeps its id.
- A wrapper name that no route has stays an `inferred` `route:?:` placeholder. The placeholder tells two cases apart:
  a name that was computed but no route was read (`reason: computed_no_route` in `metadata.unresolved[].target`, only when every
  reference to the name came from a wrapper; a name that a literal `route()` also uses has no reason, and the placeholder node never has one), and a call whose name could not be computed (`meta.target_reason` and `meta.target_via` of the
  element: `non_literal_argument`, `no_argument`, `prefix_unreadable`, `strip_leaves_space`). A function whose shape is a wrapper
  but whose prefix is not readable (a call, a property) is therefore known as a wrapper that gives no name; any other function is not.

## Consequences

- Where a wrapper is read, the controller reaches its page and the button reaches its route, so Trace shows route, services and models for these pages.
- The prefix of a route wrapper is a reading of the code, not a fact, hence `inferred`; a wrong guess shows as an unresolved placeholder, not as a wrong link.
- A name no route has stays a `route:?:` placeholder (`inferred`) and is listed in `metadata.unresolved`. On the app measured for this
  decision, in static mode, the routes of one area of the app were not in the graph (they are registered only behind a request check), so
  every wrapper link stayed a placeholder: the link gets its target as soon as those routes are read (plan open question 1).
- Cost: `composer.json` and the autoloaded files are parsed once per extractor that walks controllers or Blade.

## Not done

- Wrappers that are methods (`$this->view('x')`, a base controller method), macros, or functions in files Composer does not autoload.
- Names that are not one literal (`shopView($name)`, `shopView("orders.{$type}")`): they stay unresolved, as `view($name)` does.
- Wrappers that choose between several names, or that call another wrapper.
- A route name parameter that is not the first parameter.

## Amendment: a dead name from a strip step is reported (plan: wrapper follow-ups, part a)

The first version left open whether a `strip_leaves_space` name should be reported. It is now, because Laravel looks route names up
exactly: `panel. orders.show` never exists, so the link is dead in the app whatever Mapit reads.

- `NameWrapper::deadName()` returns the name as built. The element's target stays dynamic (`strip_leaves_space`, id still `...:?`,
  no edge) but keeps that name in its value, and the element's meta gains `target_name` (the built name), `target_call` (the call as
  written), `target_wrapper_at` (`file:line` of the wrapper) and `target_guarded` (when the wrapper checks `Route::has()`).
- `mapit:doctor` (`broken_link`) reads those off the element: an unguarded wrapper is `high` ("so the page fails to render"), the same
  as a literal `route()` to a missing name; a guarded one is `medium` (owner decision, 2026-12-15): the page renders, the link is empty.
- An app that passed `mapit:doctor` because of this gap can now exit 1: an unguarded dead name is a real `RouteNotFoundException`.
