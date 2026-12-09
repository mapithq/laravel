# `inertia-vue` fixture: expected Inertia layer (ground truth)

Hand-written from the fixture files. This is the server half: what `Route::inertia`,
`Inertia::render`, `inertia()` and `Inertia::location` say, and which Vue file each page
name resolves to. The pages directory is `resources/js/pages` (lower case), read from
the resolver in `resources/js/app.js`, not the `Pages` convention.

- `/terms` names a page whose file does not exist: the page node stays, with no file.
- `/status` and `Account/` + a query value are not literal: no page, no edge.
- `Orders/Index` is rendered by two actions; its props are the union of both calls.
- `Orders/Show` passes its props through a variable: the keys are unknown, so it is not complete.

The client half (Vue 3 and the legacy Vue 2 spellings): a link, a form or a button whose
handler calls `router` / a `useForm` form / `$inertia` is a `ui_element` of its page.
A literal URL is matched to its route by method and path (certain). A URL built from a
template string or `+` becomes a pattern (`/orders/{}`); it gets an edge, `inferred`, only
when exactly one route of that method fits, and none otherwise. A URL held in a variable is
an element with no edge. `v-if` conditions on the element or an ancestor are kept as
`visible_if`; one that reads `can.<key>` is an `authorized_by` edge when `share()` maps that
key to `can('<ability>', Model::class)` and the model has a policy. A repeated element key
gets `~2`. External links are not elements.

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
| `page:inertia::Dashboard` | `resources/js/pages/Dashboard.vue:1` |
| `page:inertia::@/Layouts/AppLayout.vue` | `resources/js/Layouts/AppLayout.vue:1` |
| `page:inertia::@/Components/OrderRow.vue` | `resources/js/Components/OrderRow.vue:1` |
| `page:inertia::@/Components/StatusBadge.vue` | `resources/js/Components/StatusBadge.vue:1` |

### `page_meta`

| id | client | file via | scan |
|---|---|---|---|
| `page:inertia::About` | `vue3` | `resolver` | `php` |
| `page:inertia::Account/Billing` | `vue3` | `resolver` | `php` |
| `page:inertia::Account/Edit` | `vue3` | `resolver` | `php` |
| `page:inertia::Billing` | `vue3` | `resolver` | `php` |
| `page:inertia::Home` | `vue3` | `resolver` | `php` |
| `page:inertia::Legal/Terms` | — | — | — |
| `page:inertia::Orders/Index` | `vue3` | `resolver` | `php` |
| `page:inertia::Orders/Show` | `vue3` | `resolver` | `php` |
| `page:inertia::Dashboard` | `vue3` | `resolver` | `php` |
| `page:inertia::@/Layouts/AppLayout.vue` | `vue3` | — | `php` |
| `page:inertia::@/Components/OrderRow.vue` | `vue3` | — | `php` |
| `page:inertia::@/Components/StatusBadge.vue` | `vue3` | — | `php` |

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

### `ui_element`

| id | label | defined at |
|---|---|---|
| `ui_element:inertia::About:link:GET:/` | `Home` | `resources/js/pages/About.vue:3` |
| `ui_element:inertia::About:button:POST:/orders` | `Order now` | `resources/js/pages/About.vue:4` |
| `ui_element:inertia::About:button:POST:/orders~2` | `Order by method` | `resources/js/pages/About.vue:5` |
| `ui_element:inertia::Account/Billing:form:POST:/orders` | `Pay` | `resources/js/pages/Account/Billing.vue:6` |
| `ui_element:inertia::Account/Edit:form:PUT:/account` | `Save changes` | `resources/js/pages/Account/Edit.vue:14` |
| `ui_element:inertia::Account/Edit:button:POST:/orders` | `Reorder` | `resources/js/pages/Account/Edit.vue:18` |
| `ui_element:inertia::Account/Edit:button:GET:/about` | `About` | `resources/js/pages/Account/Edit.vue:19` |
| `ui_element:inertia::Home:link:GET:/orders` | `Orders` | `resources/js/pages/Home.vue:14` |
| `ui_element:inertia::Home:link:GET:{next}` | `Next` | `resources/js/pages/Home.vue:15` |
| `ui_element:inertia::Home:button:GET:/about` | `About us` | `resources/js/pages/Home.vue:16` |
| `ui_element:inertia::Orders/Index:form:GET:/orders` | `Search` | `resources/js/pages/Orders/Index.vue:18` |
| `ui_element:inertia::Orders/Index:link:GET:/orders/archive` | `Archive` | `resources/js/pages/Orders/Index.vue:22` |
| `ui_element:inertia::Orders/Index:link:GET:/orders/{}` | `order.name` | `resources/js/pages/Orders/Index.vue:23` |
| `ui_element:inertia::Orders/Index:button:POST:/orders` | `New order` | `resources/js/pages/Orders/Index.vue:24` |
| `ui_element:inertia::Orders/Index:link:GET:/account` | `Account` | `resources/js/pages/Orders/Index.vue:26` |
| `ui_element:inertia::Orders/Show:button:DELETE:/orders/{}` | `Delete order` | `resources/js/pages/Orders/Show.vue:20` |
| `ui_element:inertia::Orders/Show:button:GET:/orders/{}/invoice` | `Invoice` | `resources/js/pages/Orders/Show.vue:21` |
| `ui_element:inertia::Dashboard:link:GET:route:orders.index` | `All orders` | `resources/js/pages/Dashboard.vue:16` |
| `ui_element:inertia::Dashboard:link:GET:route:account.edit` | `My account` | `resources/js/pages/Dashboard.vue:17` |
| `ui_element:inertia::Dashboard:button:POST:action:App\Http\Controllers\OrderController@store` | `New order` | `resources/js/pages/Dashboard.vue:18` |
| `ui_element:inertia::Dashboard:form:POST:action:App\Http\Controllers\OrderController@store` | `Place order` | `resources/js/pages/Dashboard.vue:19` |
| `ui_element:inertia::Dashboard:link:GET:{route(name)}` | `Dynamic route` | `resources/js/pages/Dashboard.vue:22` |
| `ui_element:inertia::@/Layouts/AppLayout.vue:link:GET:route:home` | `Home` | `resources/js/Layouts/AppLayout.vue:7` |
| `ui_element:inertia::@/Layouts/AppLayout.vue:link:GET:route:orders.index` | `Orders` | `resources/js/Layouts/AppLayout.vue:8` |
| `ui_element:inertia::@/Components/OrderRow.vue:link:GET:route:orders.show` | `order.name` | `resources/js/Components/OrderRow.vue:10` |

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
| `route:GET:/dashboard` | `page:inertia::Dashboard` |

### `navigates_to`

`redirect()->route()` and `Inertia::location(route())` both leave the page for a named route.

| from | to |
|---|---|
| `controller_action:App\Http\Controllers\OrderController@store` | `route:GET:/orders` |
| `controller_action:App\Http\Controllers\AccountController@export` | `route:GET:/orders` |
| `controller_action:App\Http\Controllers\AccountController@update` | `route:GET:/account` |
| `ui_element:inertia::About:link:GET:/` | `route:GET:/` |
| `ui_element:inertia::Account/Edit:button:GET:/about` | `route:GET:/about` |
| `ui_element:inertia::Home:link:GET:/orders` | `route:GET:/orders` |
| `ui_element:inertia::Home:button:GET:/about` | `route:GET:/about` |
| `ui_element:inertia::Orders/Index:link:GET:/orders/archive` | `route:GET:/orders/archive` |
| `ui_element:inertia::Orders/Index:link:GET:/account` | `route:GET:/account` |
| `ui_element:inertia::Orders/Show:button:GET:/orders/{}/invoice` | `route:GET:/orders/{order}/invoice` |
| `ui_element:inertia::Dashboard:link:GET:route:orders.index` | `route:GET:/orders` |
| `ui_element:inertia::Dashboard:link:GET:route:account.edit` | `route:GET:/account` |
| `ui_element:inertia::@/Layouts/AppLayout.vue:link:GET:route:home` | `route:GET:/` |
| `ui_element:inertia::@/Layouts/AppLayout.vue:link:GET:route:orders.index` | `route:GET:/orders` |
| `ui_element:inertia::@/Components/OrderRow.vue:link:GET:route:orders.show` | `route:GET:/orders/{order}` |

### `submits_to`

| from | to |
|---|---|
| `ui_element:inertia::About:button:POST:/orders` | `route:POST:/orders` |
| `ui_element:inertia::About:button:POST:/orders~2` | `route:POST:/orders` |
| `ui_element:inertia::Account/Billing:form:POST:/orders` | `route:POST:/orders` |
| `ui_element:inertia::Account/Edit:form:PUT:/account` | `route:PUT:/account` |
| `ui_element:inertia::Account/Edit:button:POST:/orders` | `route:POST:/orders` |
| `ui_element:inertia::Orders/Index:form:GET:/orders` | `route:GET:/orders` |
| `ui_element:inertia::Orders/Index:button:POST:/orders` | `route:POST:/orders` |
| `ui_element:inertia::Dashboard:button:POST:action:App\Http\Controllers\OrderController@store` | `route:POST:/orders` |
| `ui_element:inertia::Dashboard:form:POST:action:App\Http\Controllers\OrderController@store` | `route:POST:/orders` |

### `contains`

| from | to |
|---|---|
| `page:inertia::About` | `ui_element:inertia::About:link:GET:/` |
| `page:inertia::About` | `ui_element:inertia::About:button:POST:/orders` |
| `page:inertia::About` | `ui_element:inertia::About:button:POST:/orders~2` |
| `page:inertia::Account/Billing` | `ui_element:inertia::Account/Billing:form:POST:/orders` |
| `page:inertia::Account/Edit` | `ui_element:inertia::Account/Edit:form:PUT:/account` |
| `page:inertia::Account/Edit` | `ui_element:inertia::Account/Edit:button:POST:/orders` |
| `page:inertia::Account/Edit` | `ui_element:inertia::Account/Edit:button:GET:/about` |
| `page:inertia::Home` | `ui_element:inertia::Home:link:GET:/orders` |
| `page:inertia::Home` | `ui_element:inertia::Home:link:GET:{next}` |
| `page:inertia::Home` | `ui_element:inertia::Home:button:GET:/about` |
| `page:inertia::Orders/Index` | `ui_element:inertia::Orders/Index:form:GET:/orders` |
| `page:inertia::Orders/Index` | `ui_element:inertia::Orders/Index:link:GET:/orders/archive` |
| `page:inertia::Orders/Index` | `ui_element:inertia::Orders/Index:link:GET:/orders/{}` |
| `page:inertia::Orders/Index` | `ui_element:inertia::Orders/Index:button:POST:/orders` |
| `page:inertia::Orders/Index` | `ui_element:inertia::Orders/Index:link:GET:/account` |
| `page:inertia::Orders/Show` | `ui_element:inertia::Orders/Show:button:DELETE:/orders/{}` |
| `page:inertia::Orders/Show` | `ui_element:inertia::Orders/Show:button:GET:/orders/{}/invoice` |
| `page:inertia::Dashboard` | `ui_element:inertia::Dashboard:link:GET:route:orders.index` |
| `page:inertia::Dashboard` | `ui_element:inertia::Dashboard:link:GET:route:account.edit` |
| `page:inertia::Dashboard` | `ui_element:inertia::Dashboard:button:POST:action:App\Http\Controllers\OrderController@store` |
| `page:inertia::Dashboard` | `ui_element:inertia::Dashboard:form:POST:action:App\Http\Controllers\OrderController@store` |
| `page:inertia::Dashboard` | `ui_element:inertia::Dashboard:link:GET:{route(name)}` |
| `page:inertia::@/Layouts/AppLayout.vue` | `ui_element:inertia::@/Layouts/AppLayout.vue:link:GET:route:home` |
| `page:inertia::@/Layouts/AppLayout.vue` | `ui_element:inertia::@/Layouts/AppLayout.vue:link:GET:route:orders.index` |
| `page:inertia::@/Components/OrderRow.vue` | `ui_element:inertia::@/Components/OrderRow.vue:link:GET:route:orders.show` |

### `authorized_by`

Read from `v-if="$page.props.auth.can.update_orders"` on the wrapping `div`, through
`share()`'s `can('update', Order::class)`, to the model's policy. The JavaScript
expression makes it `inferred`.

| from | to | ability |
|---|---|---|
| `ui_element:inertia::Orders/Index:link:GET:/account` | `policy:App\Policies\OrderPolicy` | `update` |

### `inferred_edges`

Every other edge of the page elements is certain.

| from | to |
|---|---|
| `ui_element:inertia::Orders/Show:button:GET:/orders/{}/invoice` | `route:GET:/orders/{order}/invoice` |
| `ui_element:inertia::Orders/Index:link:GET:/account` | `policy:App\Policies\OrderPolicy` |

### `only`

Partial reloads (`only: [...]`) are kept on the edge.

| from | to | only |
|---|---|---|
| `ui_element:inertia::About:button:POST:/orders~2` | `route:POST:/orders` | `orders` |
| `ui_element:inertia::Orders/Index:form:GET:/orders` | `route:GET:/orders` | `orders` |

### `visible_if`

| id | expression |
|---|---|
| `ui_element:inertia::Orders/Index:link:GET:/account` | `$page.props.auth.can.update_orders` |

### `includes`

A layout named by `defineOptions({ layout })` and a component imported and used as a tag. A
component's own links and buttons belong to the component, not to each page that uses it.

| from | to | via |
|---|---|---|
| `page:inertia::Dashboard` | `page:inertia::@/Layouts/AppLayout.vue` | `layout` |
| `page:inertia::Dashboard` | `page:inertia::@/Components/OrderRow.vue` | `component` |
| `page:inertia::@/Components/OrderRow.vue` | `page:inertia::@/Components/StatusBadge.vue` | `component` |

### `component_kind`

| id | kind |
|---|---|
| `page:inertia::@/Layouts/AppLayout.vue` | `layout` |
| `page:inertia::@/Components/OrderRow.vue` | `component` |
| `page:inertia::@/Components/StatusBadge.vue` | `component` |

### `url_kind`

How a target was read: a Ziggy `route('name')` or a Wayfinder named route is `route`, a
Wayfinder controller action is `action` (its method in the id is the one the call makes, or
`POST` for `.form()`, and is marked `method_guessed` when the call does not say).

| id | target kind |
|---|---|
| `ui_element:inertia::Dashboard:link:GET:route:orders.index` | `route` |
| `ui_element:inertia::Dashboard:link:GET:route:account.edit` | `route` |
| `ui_element:inertia::Dashboard:button:POST:action:App\Http\Controllers\OrderController@store` | `action` |
| `ui_element:inertia::Dashboard:form:POST:action:App\Http\Controllers\OrderController@store` | `action` |
| `ui_element:inertia::Dashboard:link:GET:{route(name)}` | `dynamic` |
