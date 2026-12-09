# `inertia-vue` fixture: expected Inertia layer (ground truth)

Hand-written from the fixture files. This is the server half: what `Route::inertia`,
`Inertia::render`, `inertia()` and `Inertia::location` say, and which Vue file each page
name resolves to. The pages directory is `resources/js/pages` (lower case), read from
the resolver in `resources/js/app.js`, not the `Pages` convention.

- `/terms` names a page whose file does not exist: the page node stays, with no file.
- `/status` and `Account/` + a query value are not literal: no page, no edge.
- `Orders/Index` is rendered by two actions; its props are the union of both calls.
- `Orders/Show` passes its props through a variable: the keys are unknown, so it is not complete.

## Nodes

### `page`

| id | defined at |
|---|---|
| `page:inertia::About` | `resources/js/pages/About.vue:1` |
| `page:inertia::Account/Billing` | `resources/js/pages/Account/Billing.vue:1` |
| `page:inertia::Account/Edit` | `resources/js/pages/Account/Edit.vue:1` |
| `page:inertia::Billing` | `resources/js/pages/Billing.vue:1` |
| `page:inertia::Home` | `resources/js/pages/Home.vue:1` |
| `page:inertia::Legal/Terms` | — |
| `page:inertia::Orders/Index` | `resources/js/pages/Orders/Index.vue:1` |
| `page:inertia::Orders/Show` | `resources/js/pages/Orders/Show.vue:1` |

### `page_meta`

| id | client | file via |
|---|---|---|
| `page:inertia::About` | `vue3` | `resolver` |
| `page:inertia::Account/Billing` | `vue3` | `resolver` |
| `page:inertia::Account/Edit` | `vue3` | `resolver` |
| `page:inertia::Billing` | `vue3` | `resolver` |
| `page:inertia::Home` | `vue3` | `resolver` |
| `page:inertia::Legal/Terms` | — | — |
| `page:inertia::Orders/Index` | `vue3` | `resolver` |
| `page:inertia::Orders/Show` | `vue3` | `resolver` |

### `props`

Keys are literal array keys only. Flags: `deferred`, `optional`, `lazy`, `always`, `merge`.

| id | props | flags | complete |
|---|---|---|---|
| `page:inertia::About` | `team` | — | yes |
| `page:inertia::Account/Billing` | — | — | yes |
| `page:inertia::Account/Edit` | `mustVerify` | — | yes |
| `page:inertia::Billing` | `plan` | — | yes |
| `page:inertia::Home` | — | — | yes |
| `page:inertia::Legal/Terms` | — | — | yes |
| `page:inertia::Orders/Index` | `archived, feed, filters, flash, legacy, orders, regions, stats` | `feed=deferred+merge, flash=always, legacy=lazy, regions=optional, stats=deferred` | yes |
| `page:inertia::Orders/Show` | — | — | no |

### `middleware`

`routes/web.php` is in the `web` group, which Laravel defines; the app's own Inertia
middleware is defined where its class is.

| id | defined at |
|---|---|
| `middleware:App\Http\Middleware\HandleInertiaRequests` | `app/Http/Middleware/HandleInertiaRequests.php:9` |
| `middleware:group:web` | — |

### `shared_props`

Dotted paths of the literal arrays `share()` returns, three levels at most. The spread of
`parent::share()` adds nothing; a closure or a call is a leaf.

| id | paths |
|---|---|
| `middleware:App\Http\Middleware\HandleInertiaRequests` | `appName, auth, auth.can, auth.can.update_orders, auth.user, flash` |

## Edges

### `renders`

| from | to |
|---|---|
| `route:GET:/` | `page:inertia::Home` |
| `route:GET:/about` | `page:inertia::About` |
| `route:GET:/terms` | `page:inertia::Legal/Terms` |
| `controller_action:closure@routes/web.php:12` | `page:inertia::Billing` |
| `controller_action:App\Http\Controllers\OrderController@index` | `page:inertia::Orders/Index` |
| `controller_action:App\Http\Controllers\OrderController@archive` | `page:inertia::Orders/Index` |
| `controller_action:App\Http\Controllers\OrderController@show` | `page:inertia::Orders/Show` |
| `controller_action:App\Http\Controllers\AccountController@edit` | `page:inertia::Account/Edit` |
| `controller_action:App\Http\Controllers\AccountController@billing` | `page:inertia::Account/Billing` |

### `navigates_to`

`redirect()->route()` and `Inertia::location(route())` both leave the page for a named route.

| from | to |
|---|---|
| `controller_action:App\Http\Controllers\OrderController@store` | `route:GET:/orders` |
| `controller_action:App\Http\Controllers\AccountController@export` | `route:GET:/orders` |
