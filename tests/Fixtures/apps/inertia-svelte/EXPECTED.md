# `inertia-svelte` fixture: expected Inertia layer (ground truth)

Hand-written from the fixture files, for the Svelte client (`@inertiajs/svelte`, `.svelte`, Svelte 4 and 5 syntax). The
pages directory is `resources/js/Pages`, named by the resolver in `resources/js/app.js`.

A link, a form or a button whose handler calls `router`, a `useForm` form (`form.post()` or the
store's `$form.post()`) is a `ui_element` of its page, as is an `<a use:inertia>`. A literal URL
is matched to its route by method and path (certain). A string with holes (`"/orders/{order.id}"`,
a template string, a `+`) becomes a pattern (`/orders/{}`); it gets an edge, `inferred`, only when
exactly one route of that method fits. A URL held in a variable is an element with no edge.
`{#if cond}` above an element is `visible_if`; one that reads `auth.can.<key>` is an
`authorized_by` edge when `share()` maps that key to `can('<ability>', Model::class)` and the model
has a policy. An absolute URL is not an element. Events are `on:click`, `on:submit|preventDefault`
(Svelte 4) and `onclick`, `onsubmit` (Svelte 5).

Left to a later PR: Wayfinder and Ziggy URLs, imported child components and layouts.

## Nodes

### `page`

| id | defined at |
|---|---|
| `page:inertia::Account/Billing` | `resources/js/Pages/Account/Billing.svelte:1` |
| `page:inertia::Account/Edit` | `resources/js/Pages/Account/Edit.svelte:1` |
| `page:inertia::Home` | `resources/js/Pages/Home.svelte:1` |
| `page:inertia::Orders/Index` | `resources/js/Pages/Orders/Index.svelte:1` |
| `page:inertia::Orders/Show` | `resources/js/Pages/Orders/Show.svelte:1` |
| `page:inertia::Dashboard` | `resources/js/Pages/Dashboard.svelte:1` |
| `page:inertia::@/Layouts/AppLayout.svelte` | `resources/js/Layouts/AppLayout.svelte:1` |
| `page:inertia::@/Components/OrderRow.svelte` | `resources/js/Components/OrderRow.svelte:1` |
| `page:inertia::@/Components/StatusBadge.svelte` | `resources/js/Components/StatusBadge.svelte:1` |

### `page_meta`

| id | client | file via | scan |
|---|---|---|---|
| `page:inertia::Account/Billing` | `svelte` | `resolver` | `php` |
| `page:inertia::Account/Edit` | `svelte` | `resolver` | `php` |
| `page:inertia::Home` | `svelte` | `resolver` | `php` |
| `page:inertia::Orders/Index` | `svelte` | `resolver` | `php` |
| `page:inertia::Orders/Show` | `svelte` | `resolver` | `php` |
| `page:inertia::Dashboard` | `svelte` | `resolver` | `php` |
| `page:inertia::@/Layouts/AppLayout.svelte` | `svelte` | — | `php` |
| `page:inertia::@/Components/OrderRow.svelte` | `svelte` | — | `php` |
| `page:inertia::@/Components/StatusBadge.svelte` | `svelte` | — | `php` |

### `ui_element`

| id | label | defined at |
|---|---|---|
| `ui_element:inertia::Home:link:GET:/orders` | `Orders` | `resources/js/Pages/Home.svelte:12` |
| `ui_element:inertia::Home:link:GET:{next}` | `Next` | `resources/js/Pages/Home.svelte:13` |
| `ui_element:inertia::Home:button:GET:/orders` | `See orders` | `resources/js/Pages/Home.svelte:14` |
| `ui_element:inertia::Home:button:GET:/account` | `Account` | `resources/js/Pages/Home.svelte:15` |
| `ui_element:inertia::Home:link:GET:/account/billing` | `Billing` | `resources/js/Pages/Home.svelte:16` |
| `ui_element:inertia::Orders/Index:link:GET:/orders/{}` | `order.name` | `resources/js/Pages/Orders/Index.svelte:15` |
| `ui_element:inertia::Orders/Index:form:POST:/orders` | `Create order` | `resources/js/Pages/Orders/Index.svelte:17` |
| `ui_element:inertia::Orders/Index:button:POST:/orders` | `Draft order` | `resources/js/Pages/Orders/Index.svelte:21` |
| `ui_element:inertia::Orders/Index:link:GET:/account` | `Account settings` | `resources/js/Pages/Orders/Index.svelte:23` |
| `ui_element:inertia::Orders/Show:button:DELETE:/orders/{}` | `Delete order` | `resources/js/Pages/Orders/Show.svelte:7` |
| `ui_element:inertia::Orders/Show:button:GET:/orders/{}/invoice` | `Invoice` | `resources/js/Pages/Orders/Show.svelte:8` |
| `ui_element:inertia::Account/Edit:form:PUT:/account` | `Save changes` | `resources/js/Pages/Account/Edit.svelte:12` |
| `ui_element:inertia::Account/Edit:button:POST:/orders` | `Reorder` | `resources/js/Pages/Account/Edit.svelte:16` |
| `ui_element:inertia::Account/Billing:form:POST:/orders` | `Pay` | `resources/js/Pages/Account/Billing.svelte:5` |
| `ui_element:inertia::Dashboard:link:GET:route:orders.index` | `All orders` | `resources/js/Pages/Dashboard.svelte:16` |
| `ui_element:inertia::Dashboard:link:GET:route:account.edit` | `My account` | `resources/js/Pages/Dashboard.svelte:17` |
| `ui_element:inertia::Dashboard:button:POST:action:App\Http\Controllers\OrderController@store` | `New order` | `resources/js/Pages/Dashboard.svelte:18` |
| `ui_element:inertia::Dashboard:form:POST:action:App\Http\Controllers\OrderController@store` | `Place order` | `resources/js/Pages/Dashboard.svelte:19` |
| `ui_element:inertia::Dashboard:link:GET:{route(name)}` | `Dynamic route` | `resources/js/Pages/Dashboard.svelte:22` |
| `ui_element:inertia::@/Layouts/AppLayout.svelte:link:GET:route:home` | `Home` | `resources/js/Layouts/AppLayout.svelte:8` |
| `ui_element:inertia::@/Layouts/AppLayout.svelte:link:GET:route:orders.index` | `Orders` | `resources/js/Layouts/AppLayout.svelte:9` |
| `ui_element:inertia::@/Components/OrderRow.svelte:link:GET:route:orders.show` | `order.name` | `resources/js/Components/OrderRow.svelte:9` |

## Edges

### `renders`

| from | to |
|---|---|
| `route:GET:/` | `page:inertia::Home` |
| `route:GET:/account/billing` | `page:inertia::Account/Billing` |
| `controller_action:App\Http\Controllers\OrderController@index` | `page:inertia::Orders/Index` |
| `controller_action:App\Http\Controllers\OrderController@show` | `page:inertia::Orders/Show` |
| `controller_action:App\Http\Controllers\AccountController@edit` | `page:inertia::Account/Edit` |
| `route:GET:/dashboard` | `page:inertia::Dashboard` |

### `navigates_to`

The first three are `redirect()->route()` in a controller.

| from | to |
|---|---|
| `controller_action:App\Http\Controllers\OrderController@store` | `route:GET:/orders` |
| `controller_action:App\Http\Controllers\OrderController@destroy` | `route:GET:/orders` |
| `controller_action:App\Http\Controllers\AccountController@update` | `route:GET:/account` |
| `ui_element:inertia::Home:link:GET:/orders` | `route:GET:/orders` |
| `ui_element:inertia::Home:button:GET:/orders` | `route:GET:/orders` |
| `ui_element:inertia::Home:button:GET:/account` | `route:GET:/account` |
| `ui_element:inertia::Home:link:GET:/account/billing` | `route:GET:/account/billing` |
| `ui_element:inertia::Orders/Index:link:GET:/orders/{}` | `route:GET:/orders/{order}` |
| `ui_element:inertia::Orders/Index:link:GET:/account` | `route:GET:/account` |
| `ui_element:inertia::Orders/Show:button:GET:/orders/{}/invoice` | `route:GET:/orders/{order}/invoice` |
| `ui_element:inertia::Dashboard:link:GET:route:orders.index` | `route:GET:/orders` |
| `ui_element:inertia::Dashboard:link:GET:route:account.edit` | `route:GET:/account` |
| `ui_element:inertia::@/Layouts/AppLayout.svelte:link:GET:route:home` | `route:GET:/` |
| `ui_element:inertia::@/Layouts/AppLayout.svelte:link:GET:route:orders.index` | `route:GET:/orders` |
| `ui_element:inertia::@/Components/OrderRow.svelte:link:GET:route:orders.show` | `route:GET:/orders/{order}` |

### `submits_to`

| from | to |
|---|---|
| `ui_element:inertia::Orders/Index:form:POST:/orders` | `route:POST:/orders` |
| `ui_element:inertia::Orders/Index:button:POST:/orders` | `route:POST:/orders` |
| `ui_element:inertia::Orders/Show:button:DELETE:/orders/{}` | `route:DELETE:/orders/{order}` |
| `ui_element:inertia::Account/Edit:form:PUT:/account` | `route:PUT:/account` |
| `ui_element:inertia::Account/Edit:button:POST:/orders` | `route:POST:/orders` |
| `ui_element:inertia::Account/Billing:form:POST:/orders` | `route:POST:/orders` |
| `ui_element:inertia::Dashboard:button:POST:action:App\Http\Controllers\OrderController@store` | `route:POST:/orders` |
| `ui_element:inertia::Dashboard:form:POST:action:App\Http\Controllers\OrderController@store` | `route:POST:/orders` |

### `contains`

| from | to |
|---|---|
| `page:inertia::Home` | `ui_element:inertia::Home:link:GET:/orders` |
| `page:inertia::Home` | `ui_element:inertia::Home:link:GET:{next}` |
| `page:inertia::Home` | `ui_element:inertia::Home:button:GET:/orders` |
| `page:inertia::Home` | `ui_element:inertia::Home:button:GET:/account` |
| `page:inertia::Home` | `ui_element:inertia::Home:link:GET:/account/billing` |
| `page:inertia::Orders/Index` | `ui_element:inertia::Orders/Index:link:GET:/orders/{}` |
| `page:inertia::Orders/Index` | `ui_element:inertia::Orders/Index:form:POST:/orders` |
| `page:inertia::Orders/Index` | `ui_element:inertia::Orders/Index:button:POST:/orders` |
| `page:inertia::Orders/Index` | `ui_element:inertia::Orders/Index:link:GET:/account` |
| `page:inertia::Orders/Show` | `ui_element:inertia::Orders/Show:button:DELETE:/orders/{}` |
| `page:inertia::Orders/Show` | `ui_element:inertia::Orders/Show:button:GET:/orders/{}/invoice` |
| `page:inertia::Account/Edit` | `ui_element:inertia::Account/Edit:form:PUT:/account` |
| `page:inertia::Account/Edit` | `ui_element:inertia::Account/Edit:button:POST:/orders` |
| `page:inertia::Account/Billing` | `ui_element:inertia::Account/Billing:form:POST:/orders` |
| `page:inertia::Dashboard` | `ui_element:inertia::Dashboard:link:GET:route:orders.index` |
| `page:inertia::Dashboard` | `ui_element:inertia::Dashboard:link:GET:route:account.edit` |
| `page:inertia::Dashboard` | `ui_element:inertia::Dashboard:button:POST:action:App\Http\Controllers\OrderController@store` |
| `page:inertia::Dashboard` | `ui_element:inertia::Dashboard:form:POST:action:App\Http\Controllers\OrderController@store` |
| `page:inertia::Dashboard` | `ui_element:inertia::Dashboard:link:GET:{route(name)}` |
| `page:inertia::@/Layouts/AppLayout.svelte` | `ui_element:inertia::@/Layouts/AppLayout.svelte:link:GET:route:home` |
| `page:inertia::@/Layouts/AppLayout.svelte` | `ui_element:inertia::@/Layouts/AppLayout.svelte:link:GET:route:orders.index` |
| `page:inertia::@/Components/OrderRow.svelte` | `ui_element:inertia::@/Components/OrderRow.svelte:link:GET:route:orders.show` |

### `authorized_by`

Read from `{#if auth.can.update_orders}`, through `share()`'s `can('update', Order::class)`,
to the model's policy. The JavaScript expression makes it `inferred`.

| from | to | ability |
|---|---|---|
| `ui_element:inertia::Orders/Index:link:GET:/account` | `policy:App\Policies\OrderPolicy` | `update` |

### `inferred_edges`

Every other edge of the page elements is certain.

| from | to |
|---|---|
| `ui_element:inertia::Orders/Index:link:GET:/orders/{}` | `route:GET:/orders/{order}` |
| `ui_element:inertia::Orders/Show:button:DELETE:/orders/{}` | `route:DELETE:/orders/{order}` |
| `ui_element:inertia::Orders/Show:button:GET:/orders/{}/invoice` | `route:GET:/orders/{order}/invoice` |
| `ui_element:inertia::Orders/Index:link:GET:/account` | `policy:App\Policies\OrderPolicy` |

### `only`

Partial reloads (`only: [...]`) are kept on the edge.

| from | to | only |
|---|---|---|
| `ui_element:inertia::Orders/Index:form:POST:/orders` | `route:POST:/orders` | `orders` |

### `visible_if`

| id | expression |
|---|---|
| `ui_element:inertia::Orders/Index:link:GET:/account` | `auth.can.update_orders` |

### `includes`

The layout the page names and the components it uses as tags. A component's own links belong
to the component, once.

| from | to | via |
|---|---|---|
| `page:inertia::Dashboard` | `page:inertia::@/Layouts/AppLayout.svelte` | `layout` |
| `page:inertia::Dashboard` | `page:inertia::@/Components/OrderRow.svelte` | `component` |
| `page:inertia::@/Components/OrderRow.svelte` | `page:inertia::@/Components/StatusBadge.svelte` | `component` |

### `component_kind`

| id | kind |
|---|---|
| `page:inertia::@/Layouts/AppLayout.svelte` | `layout` |
| `page:inertia::@/Components/OrderRow.svelte` | `component` |
| `page:inertia::@/Components/StatusBadge.svelte` | `component` |

### `url_kind`

| id | target kind |
|---|---|
| `ui_element:inertia::Dashboard:link:GET:route:orders.index` | `route` |
| `ui_element:inertia::Dashboard:link:GET:route:account.edit` | `route` |
| `ui_element:inertia::Dashboard:button:POST:action:App\Http\Controllers\OrderController@store` | `action` |
| `ui_element:inertia::Dashboard:form:POST:action:App\Http\Controllers\OrderController@store` | `action` |
| `ui_element:inertia::Dashboard:link:GET:{route(name)}` | `dynamic` |
