# `app-helpers` fixture: expected edges (ground truth)

Hand-written from the files of this app. The shop is invented. `composer.json` autoloads `app/helpers.php`,
which declares wrappers around `view()` and `route()`; see ADR 0037. Read after a full static scan
(extractors and resolver), so route names are linked.

An edge through a wrapper has `meta.via: helper:<function>` and is `inferred`, except a call of a wrapper
that is one `return view('<literal>' . $name, ...)` (or `return view($name)`), which is `certain`.

## The wrappers

| function | what it is | read as |
|---|---|---|
| `shopView` | one `return view('panel.' . $view, ...)` | view wrapper, plain: `certain` |
| `shopBareView` | one `return view($name, ...)` | view wrapper, plain: `certain` |
| `shopConfigView` | `view(config('shop.view_prefix', 'panel.') . $name)` | view wrapper, prefix is the config default: `inferred` |
| `shopGuardView` | `$name = panelGuard() . '.' . $name; return view($name);`, `panelGuard()` returns `'panel'` | view wrapper, prefix from an app function: `inferred` |
| `shopViewIf` | a condition around `view(...)` | not a wrapper |
| `shopUpperView` | `view('panel.' . strtoupper($name))` | not a wrapper |
| `shopRoute` | strips `panel.` from the name, adds it back, `Route::has(...) ? route(...) : ''` | route wrapper |
| `shopSpacedRoute` | the same, but the strip leaves a space (`str_replace('panel.', ' ', ...)`) | route wrapper; a name that already has the prefix cannot be told |
| `shopPlainRoute` | `return route('panel.' . $name, $params)` | route wrapper |
| `shopRouteIf` | a condition before `route(...)` | not a wrapper |
| `shopUserRoute` | `route(auth()->user()->panel . '.' . $name, $params)` | route wrapper whose prefix cannot be read: no name |

### `renders`

| id | confidence | via | evidence |
|---|---|---|---|
| `controller_action:App\Http\Controllers\OrderController@index\|renders\|page:panel.orders.index` | certain | helper:shopView | `app/Http/Controllers/OrderController.php:9` |
| `controller_action:App\Http\Controllers\OrderController@show\|renders\|page:panel.orders.show` | certain | helper:shopView | `app/Http/Controllers/OrderController.php:14` |
| `controller_action:App\Http\Controllers\OrderController@row\|renders\|page:panel.orders.row` | certain | helper:shopView | `app/Http/Controllers/OrderController.php:24` |
| `controller_action:App\Http\Controllers\OrderController@bare\|renders\|page:panel.orders.bare` | certain | helper:shopBareView | `app/Http/Controllers/OrderController.php:29` |
| `controller_action:App\Http\Controllers\OrderController@configured\|renders\|page:panel.orders.config` | inferred | helper:shopConfigView | `app/Http/Controllers/OrderController.php:34` |
| `controller_action:App\Http\Controllers\OrderController@guarded\|renders\|page:panel.orders.guard` | inferred | helper:shopGuardView | `app/Http/Controllers/OrderController.php:39` |
| `controller_action:App\Http\Controllers\OrderController@dynamic\|renders\|page:panel.orders.dynamic` | certain | helper:shopView | `app/Http/Controllers/OrderController.php:49` |
| `controller_action:App\Http\Controllers\OrderController@decoys\|renders\|page:panel.orders.decoys` | certain | — | `app/Http/Controllers/OrderController.php:58` |
| `controller_action:App\Http\Controllers\OrderController@pair\|renders\|page:panel.orders.left` | certain | helper:shopView | `app/Http/Controllers/OrderController.php:64` |
| `controller_action:App\Http\Controllers\OrderController@pair\|renders\|page:panel.orders.right` | certain | helper:shopView | `app/Http/Controllers/OrderController.php:67` |
| `controller_action:App\Http\Controllers\OrderController@legacy\|renders\|page:panel.orders.legacy` | certain | — | `app/Http/Controllers/OrderController.php:72` |

`dynamic` calls `shopView($name)`, `shopView("orders.{$type}")` and `shopView('orders/' . $type)` first: a name that
is not one literal gives no edge. `pair` calls the wrapper twice with two literals: two edges. `decoys` calls `shopViewIf`, `shopUpperView` and an unknown function: no edge.

### `navigates_to`

| id | confidence | via | evidence |
|---|---|---|---|
| `controller_action:App\Http\Controllers\OrderController@update\|navigates_to\|route:GET:/panel/orders` | certain | — | `app/Http/Controllers/OrderController.php:19` |
| `ui_element:panel.orders.index:link:GET:panel.orders.show\|navigates_to\|route:GET:/panel/orders/{order}` | inferred | helper:shopRoute | `resources/views/panel/orders/index.blade.php:1` |
| `ui_element:panel.orders.index:link:GET:panel.orders.row\|navigates_to\|route:GET:/panel/orders/{order}/row` | inferred | helper:shopRoute | `resources/views/panel/orders/index.blade.php:6` |
| `ui_element:panel.orders.index:link:GET:panel.orders.bare\|navigates_to\|route:GET:/panel/orders/{order}/bare` | inferred | helper:shopSpacedRoute | `resources/views/panel/orders/index.blade.php:8` |
| `ui_element:panel.orders.index:link:GET:panel.orders.config\|navigates_to\|route:GET:/panel/orders/{order}/config` | inferred | helper:shopPlainRoute | `resources/views/panel/orders/index.blade.php:11` |
| `ui_element:panel.orders.index:link:GET:?~4\|navigates_to\|route:GET:/panel/orders` | inferred | helper:shopRoute | `resources/views/panel/orders/index.blade.php:12` |
| `ui_element:panel.orders.index:link:GET:?~4\|navigates_to\|route:GET:/panel/orders/{order}/guard` | inferred | helper:shopRoute | `resources/views/panel/orders/index.blade.php:12` |
| `ui_element:panel.orders.index:link:GET:panel.orders.missing\|navigates_to\|route:?:panel.orders.missing` | inferred | helper:shopRoute | `resources/views/panel/orders/index.blade.php:13` |
| `ui_element:panel.orders.index:link:GET:panel.orders.index\|navigates_to\|route:GET:/panel/orders` | certain | — | `resources/views/panel/orders/index.blade.php:14` |

Line 6: `shopRoute('panel.orders.row')` already has the prefix, which the wrapper strips and adds again.
Line 7, `shopSpacedRoute('panel.orders.row')`, has no edge: the wrapper leaves a space in that name. Lines 9 and 10
(a variable name, `shopRouteIf`) have none either. Line 12 is a ternary of two wrapper calls: both branches.
Line 13 names no route; the wrapper would give an empty link, so it is not a `broken_link`.

### `submits_to`

| id | confidence | via | evidence |
|---|---|---|---|
| `ui_element:panel.orders.index:button:POST:panel.orders.update\|submits_to\|route:PUT:/panel/orders/{order}` | inferred | helper:shopRoute | `resources/views/panel/orders/index.blade.php:2` |

### Why a link has no target, or no route

A link that calls a wrapper but gets no name has `meta.target_via: helper:<function>` and `meta.target_reason`. A name that was
computed but that no route has gives a placeholder, and its `metadata.unresolved[].target.reason` is `computed_no_route`.

| line | call | `target_reason` |
|---|---|---|
| 7 | `shopSpacedRoute('panel.orders.row', ...)`: the strip leaves a space | strip_leaves_space |
| 9 | `shopRoute($name)` | non_literal_argument |
| 10 | `shopRouteIf(...)`: not a wrapper | (none) |
| 15 | `shopUserRoute('orders.show', ...)` | prefix_unreadable |
| 16 | `shopRoute()` | no_argument |

Line 13, `shopRoute('orders.missing')`, is a computed name no route has: `route:?:panel.orders.missing`, `reason: computed_no_route`.
