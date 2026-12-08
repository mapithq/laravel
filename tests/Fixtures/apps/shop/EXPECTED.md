# `shop` fixture — expected graph (ground truth)

Hand-written list of every node and edge a **perfect** `mapit:scan` of this app
produces. It is the accuracy contract for every extractor: a scan is scored by
comparing its node ids and edge ids (and their `confidence`) to the lists below.
Anything missing lowers recall; anything extra lowers precision.

IDs follow [graph schema v1](../../../../docs/graph-schema.md) exactly. All paths
are relative to this folder. `file:line` references are checked by
`tests/Unit/Fixtures/ShopFixtureTest.php`: if you edit the fixture, update the
lines here in the same change.

Unless a row says otherwise, `confidence` is `certain`.

## Totals

| Node type | Count | | Edge type | Count |
|---|---|---|---|---|
| `route` | 8 | | `handled_by` | 8 |
| `controller_action` | 8 | | `protected_by` | 10 |
| `middleware` | 3 | | `renders` | 3 |
| `form_request` | 1 | | `navigates_to` | 6 |
| `service` | 1 | | `submits_to` | 1 |
| `model` | 4 | | `contains` | 5 |
| `table` | 4 | | `includes` | 4 |
| `event` | 1 | | `validated_by` | 1 |
| `listener` | 1 | | `authorized_by` | 2 |
| `job` | 1 | | `calls` | 1 |
| `policy` | 1 | | `reads` | 3 |
| `external_api` | 1 | | `writes` | 1 |
| `page` | 5 | | `relates_to` | 5 |
| `ui_element` | 5 | | `maps_to_table` | 4 |
| `notification` | 1 | | `dispatches` | 4 |
| `mailable` | 1 | | `listens` | 1 |
| `command` | 1 | | `schedules` | 1 |
| `scheduler` | 1 | | | |
| | | | `requests_external` | 1 |
| | | | `references` | 3 |
| | | | `governs` | 1 |
| **Total** | **48** | | **Total** | **65** |

All 65 edges are `certain`. This fixture has no dynamic code on purpose; inferred
edges get their own fixture.

---

## Nodes

### `route` (8)

`web` routes get the `/` prefix and the `web` group, `api` routes the `/api`
prefix and the `api` group (both from `bootstrap/app.php`). `HEAD` is dropped.

| id | name | defined at |
|---|---|---|
| `route:GET:/` | `home` | `routes/web.php:9` |
| `route:GET:/health` | `health` | `routes/web.php:11` |
| `route:GET:/products` | `products.index` | `routes/web.php:13` |
| `route:GET:/products/{product}` | `products.show` | `routes/web.php:13` |
| `route:GET:/shop/checkout` | `checkout.show` | `routes/web.php:16` |
| `route:POST:/shop/orders` | `orders.store` | `routes/web.php:17` |
| `route:GET:/api/products` | `api.products.index` | `routes/api.php:6` |
| `route:GET:/api/products/{product}` | `api.products.show` | `routes/api.php:7` |

`Route::resource(...)->only(['index', 'show'])` yields exactly two routes, both
defined on the `resource` line.

### `controller_action` (8)

| id | defined at |
|---|---|
| `controller_action:App\Http\Controllers\HomeController@__invoke` | `app/Http/Controllers/HomeController.php:9` |
| `controller_action:closure@routes/web.php:11` | `routes/web.php:11` |
| `controller_action:App\Http\Controllers\ProductController@index` | `app/Http/Controllers/ProductController.php:10` |
| `controller_action:App\Http\Controllers\ProductController@show` | `app/Http/Controllers/ProductController.php:17` |
| `controller_action:App\Http\Controllers\CheckoutController@show` | `app/Http/Controllers/CheckoutController.php:10` |
| `controller_action:App\Http\Controllers\OrderController@store` | `app/Http/Controllers/OrderController.php:12` |
| `controller_action:App\Http\Controllers\Api\ProductController@index` | `app/Http/Controllers/Api/ProductController.php:11` |
| `controller_action:App\Http\Controllers\Api\ProductController@show` | `app/Http/Controllers/Api/ProductController.php:16` |

The two `ProductController`s share a short name; only the FQCN tells them apart.

### `middleware` (3)

Framework middleware: `file` and `line` are `null`. Evidence is where it is applied.

| id | evidence |
|---|---|
| `middleware:group:web` | `bootstrap/app.php:9` |
| `middleware:group:api` | `bootstrap/app.php:10` |
| `middleware:auth` | `routes/web.php:15` |

### `form_request`, `service`, `event`, `listener`, `job`, `policy` (1 each)

| id | defined at | notes |
|---|---|---|
| `form_request:App\Http\Requests\StoreOrderRequest` | `app/Http/Requests/StoreOrderRequest.php:7` | `meta.rules` keys: `shipping_address`, `items`, `items.*.product_id`, `items.*.quantity` |
| `service:App\Services\OrderService` | `app/Services/OrderService.php:11` | |
| `event:App\Events\OrderPlaced` | `app/Events/OrderPlaced.php:9` | |
| `listener:App\Listeners\SendInvoiceListener` | `app/Listeners/SendInvoiceListener.php:8` | |
| `job:App\Jobs\SendReceiptJob` | `app/Jobs/SendReceiptJob.php:10` | queued (`ShouldQueue`) |
| `policy:App\Policies\OrderPolicy` | `app/Policies/OrderPolicy.php:7` | abilities: `create` |

### `notification`, `mailable`, `command`, `scheduler` (1 each)

| id | defined at | notes |
|---|---|---|
| `notification:App\Notifications\OrderConfirmed` | `app/Notifications/OrderConfirmed.php:8` | `channels`: `database`, `mail` |
| `mailable:App\Mail\OrderReceipt` | `app/Mail/OrderReceipt.php:7` | |
| `command:orders:prune` | `app/Console/Commands/PruneOrders.php:7` | |
| `scheduler:schedule` | `routes/console.php:5` | |

### `model` (4)

| id | defined at |
|---|---|
| `model:App\Models\User` | `app/Models/User.php:8` |
| `model:App\Models\Order` | `app/Models/Order.php:9` |
| `model:App\Models\OrderItem` | `app/Models/OrderItem.php:8` |
| `model:App\Models\Product` | `app/Models/Product.php:7` |

### `table` (4)

Defined by the `Schema::create` line of each migration.

| id | defined at | columns | foreign keys |
|---|---|---|---|
| `table:users` | `database/migrations/0001_01_01_000000_create_users_table.php:11` | `id`, `name`, `email` (unique), `password`, `created_at`, `updated_at` | — |
| `table:products` | `database/migrations/2026_01_01_000001_create_products_table.php:11` | `id`, `name`, `price`, `stock`, `created_at`, `updated_at` | — |
| `table:orders` | `database/migrations/2026_01_01_000002_create_orders_table.php:11` | `id`, `user_id`, `shipping_address`, `status`, `created_at`, `updated_at` | `user_id` → `users.id` (cascade on delete) |
| `table:order_items` | `database/migrations/2026_01_01_000003_create_order_items_table.php:11` | `id`, `order_id`, `product_id`, `quantity`, `unit_price`, `created_at`, `updated_at` | `order_id` → `orders.id` (cascade on delete), `product_id` → `products.id` |

Foreign keys are in `meta` and are also `references` edges.

### `external_api` (1)

| id | evidence |
|---|---|
| `external_api:payments.example.com` | `app/Services/OrderService.php:26` |

`file` and `line` are `null` (it is not defined in the app).

### `page` (5)

Defined at line 1 of the view file.

| id | file |
|---|---|
| `page:layouts.app` | `resources/views/layouts/app.blade.php:1` |
| `page:checkout` | `resources/views/checkout.blade.php:1` |
| `page:products.index` | `resources/views/products/index.blade.php:1` |
| `page:products.show` | `resources/views/products/show.blade.php:1` |
| `page:partials.cart-summary` | `resources/views/partials/cart-summary.blade.php:1` |

### `ui_element` (5)

| id | label | defined at |
|---|---|---|
| `ui_element:layouts.app:link:GET:home` | `Shop` | `resources/views/layouts/app.blade.php:9` |
| `ui_element:checkout:button:POST:orders.store` | `Confirm order` | `resources/views/checkout.blade.php:14` |
| `ui_element:checkout:link:GET:products.index` | `Continue shopping` | `resources/views/checkout.blade.php:18` |
| `ui_element:products.index:link:GET:products.show` | `{{ $product->name }}` | `resources/views/products/index.blade.php:11` |
| `ui_element:partials.cart-summary:link:GET:checkout.show` | `Go to checkout` | `resources/views/partials/cart-summary.blade.php:2` |

- A form is represented by its submit button (as in the schema example). The
  button takes the form's method and action; the `<form>` itself is not a node.
  Its evidence includes the `<form>` line `resources/views/checkout.blade.php:8`.
- A link inside `@foreach` is one element, labelled with its raw Blade expression.

---

## Edges

Edge ids follow schema section 7 (`from|type|to`, plus `#from_method>method`
when either is set). They are given explicitly where a method part applies.

### `handled_by` (8) — route → controller_action

| from | to | evidence |
|---|---|---|
| `route:GET:/` | `controller_action:App\Http\Controllers\HomeController@__invoke` | `routes/web.php:9` |
| `route:GET:/health` | `controller_action:closure@routes/web.php:11` | `routes/web.php:11` |
| `route:GET:/products` | `controller_action:App\Http\Controllers\ProductController@index` | `routes/web.php:13` |
| `route:GET:/products/{product}` | `controller_action:App\Http\Controllers\ProductController@show` | `routes/web.php:13` |
| `route:GET:/shop/checkout` | `controller_action:App\Http\Controllers\CheckoutController@show` | `routes/web.php:16` |
| `route:POST:/shop/orders` | `controller_action:App\Http\Controllers\OrderController@store` | `routes/web.php:17` |
| `route:GET:/api/products` | `controller_action:App\Http\Controllers\Api\ProductController@index` | `routes/api.php:6` |
| `route:GET:/api/products/{product}` | `controller_action:App\Http\Controllers\Api\ProductController@show` | `routes/api.php:7` |

### `protected_by` (10) — route → middleware

| from | to | `meta.position` | evidence |
|---|---|---|---|
| `route:GET:/` | `middleware:group:web` | 0 | `bootstrap/app.php:9` |
| `route:GET:/health` | `middleware:group:web` | 0 | `bootstrap/app.php:9` |
| `route:GET:/products` | `middleware:group:web` | 0 | `bootstrap/app.php:9` |
| `route:GET:/products/{product}` | `middleware:group:web` | 0 | `bootstrap/app.php:9` |
| `route:GET:/shop/checkout` | `middleware:group:web` | 0 | `bootstrap/app.php:9` |
| `route:GET:/shop/checkout` | `middleware:auth` | 1 | `routes/web.php:15` |
| `route:POST:/shop/orders` | `middleware:group:web` | 0 | `bootstrap/app.php:9` |
| `route:POST:/shop/orders` | `middleware:auth` | 1 | `routes/web.php:15` |
| `route:GET:/api/products` | `middleware:group:api` | 0 | `bootstrap/app.php:10` |
| `route:GET:/api/products/{product}` | `middleware:group:api` | 0 | `bootstrap/app.php:10` |

### `renders` (3) — controller_action → page

| from | to | evidence |
|---|---|---|
| `controller_action:App\Http\Controllers\CheckoutController@show` | `page:checkout` | `app/Http/Controllers/CheckoutController.php:12` |
| `controller_action:App\Http\Controllers\ProductController@index` | `page:products.index` | `app/Http/Controllers/ProductController.php:14` |
| `controller_action:App\Http\Controllers\ProductController@show` | `page:products.show` | `app/Http/Controllers/ProductController.php:19` |

### `navigates_to` (6) — ui_element / controller_action → route

| from | to | evidence |
|---|---|---|
| `ui_element:layouts.app:link:GET:home` | `route:GET:/` | `resources/views/layouts/app.blade.php:9` |
| `ui_element:checkout:link:GET:products.index` | `route:GET:/products` | `resources/views/checkout.blade.php:18` |
| `ui_element:products.index:link:GET:products.show` | `route:GET:/products/{product}` | `resources/views/products/index.blade.php:11` |
| `ui_element:partials.cart-summary:link:GET:checkout.show` | `route:GET:/shop/checkout` | `resources/views/partials/cart-summary.blade.php:2` |
| `controller_action:App\Http\Controllers\HomeController@__invoke` | `route:GET:/products` | `app/Http/Controllers/HomeController.php:11` |
| `controller_action:App\Http\Controllers\OrderController@store` | `route:GET:/` | `app/Http/Controllers/OrderController.php:18` |

The two controller rows come from `redirect()->route(...)`.

### `submits_to` (1) — ui_element → route

| from | to | evidence |
|---|---|---|
| `ui_element:checkout:button:POST:orders.store` | `route:POST:/shop/orders` | `resources/views/checkout.blade.php:8`, `resources/views/checkout.blade.php:14` |

### `contains` (5) — page → ui_element

| from | to | evidence |
|---|---|---|
| `page:layouts.app` | `ui_element:layouts.app:link:GET:home` | `resources/views/layouts/app.blade.php:9` |
| `page:checkout` | `ui_element:checkout:button:POST:orders.store` | `resources/views/checkout.blade.php:14` |
| `page:checkout` | `ui_element:checkout:link:GET:products.index` | `resources/views/checkout.blade.php:18` |
| `page:products.index` | `ui_element:products.index:link:GET:products.show` | `resources/views/products/index.blade.php:11` |
| `page:partials.cart-summary` | `ui_element:partials.cart-summary:link:GET:checkout.show` | `resources/views/partials/cart-summary.blade.php:2` |

### `includes` (4) — page → page

| from | to | `meta.directive` | evidence |
|---|---|---|---|
| `page:checkout` | `page:layouts.app` | `extends` | `resources/views/checkout.blade.php:1` |
| `page:products.index` | `page:layouts.app` | `extends` | `resources/views/products/index.blade.php:1` |
| `page:products.show` | `page:layouts.app` | `extends` | `resources/views/products/show.blade.php:1` |
| `page:products.index` | `page:partials.cart-summary` | `include` | `resources/views/products/index.blade.php:16` |

### `validated_by` (1) — controller_action → form_request

| from | to | meta | evidence |
|---|---|---|---|
| `controller_action:App\Http\Controllers\OrderController@store` | `form_request:App\Http\Requests\StoreOrderRequest` | `via: type-hint` | `app/Http/Controllers/OrderController.php:12` |

### `authorized_by` (2) — controller_action / ui_element → policy

The policy is found from `Order::class` by Laravel's policy naming convention.

| from | to | meta | evidence |
|---|---|---|---|
| `controller_action:App\Http\Controllers\OrderController@store` | `policy:App\Policies\OrderPolicy` | `ability: create`, `via: convention` | `app/Http/Controllers/OrderController.php:14` |
| `ui_element:checkout:button:POST:orders.store` | `policy:App\Policies\OrderPolicy` | `ability: create`, `via: convention` | `resources/views/checkout.blade.php:13` |

### `calls` (1) — → service

| id | meta | evidence |
|---|---|---|
| `controller_action:App\Http\Controllers\OrderController@store\|calls\|service:App\Services\OrderService#store>create` | `from_method: store`, `method: create`, `via: method-injection` | `app/Http/Controllers/OrderController.php:16` |

### `reads` (3) / `writes` (1) — → model

| id | meta | evidence |
|---|---|---|
| `controller_action:App\Http\Controllers\ProductController@index\|reads\|model:App\Models\Product#index>query` | `from_method: index`, `method: query` | `app/Http/Controllers/ProductController.php:12` |
| `controller_action:App\Http\Controllers\Api\ProductController@index\|reads\|model:App\Models\Product#index>query` | `from_method: index`, `method: query` | `app/Http/Controllers/Api/ProductController.php:13` |
| `controller_action:App\Http\Controllers\Api\ProductController@show\|reads\|model:App\Models\Product#show>findOrFail` | `from_method: show`, `method: findOrFail` | `app/Http/Controllers/Api/ProductController.php:18` |
| `service:App\Services\OrderService\|writes\|model:App\Models\Order#create>create` | `from_method: create`, `method: create` | `app/Services/OrderService.php:18` |

### `relates_to` (5) — model → model

No key is written in code, so each follows Laravel's naming convention (`via: convention`).
The relation name is part of the edge id.

| id | meta | evidence |
|---|---|---|
| `model:App\Models\User\|relates_to\|model:App\Models\Order#orders` | `relation: hasMany`, `name: orders`, `foreign_key: user_id`, `via: convention` | `app/Models/User.php:16` |
| `model:App\Models\Order\|relates_to\|model:App\Models\User#user` | `relation: belongsTo`, `name: user`, `foreign_key: user_id`, `via: convention` | `app/Models/Order.php:15` |
| `model:App\Models\Order\|relates_to\|model:App\Models\OrderItem#items` | `relation: hasMany`, `name: items`, `foreign_key: order_id`, `via: convention` | `app/Models/Order.php:20` |
| `model:App\Models\OrderItem\|relates_to\|model:App\Models\Order#order` | `relation: belongsTo`, `name: order`, `foreign_key: order_id`, `via: convention` | `app/Models/OrderItem.php:14` |
| `model:App\Models\OrderItem\|relates_to\|model:App\Models\Product#product` | `relation: belongsTo`, `name: product`, `foreign_key: product_id`, `via: convention` | `app/Models/OrderItem.php:19` |

### `governs` (1) — policy → model

| from | to | meta | evidence |
|---|---|---|---|
| `policy:App\Policies\OrderPolicy` | `model:App\Models\Order` | `via: convention` | `app/Policies/OrderPolicy.php:7` |

### `maps_to_table` (4) — model → table

All by convention (`via: convention`, no `$table` property in any model).

| from | to | evidence |
|---|---|---|
| `model:App\Models\User` | `table:users` | `app/Models/User.php:8` |
| `model:App\Models\Order` | `table:orders` | `app/Models/Order.php:9` |
| `model:App\Models\OrderItem` | `table:order_items` | `app/Models/OrderItem.php:8` |
| `model:App\Models\Product` | `table:products` | `app/Models/Product.php:7` |

### `references` (3) — table → table

| id | meta | evidence |
|---|---|---|
| `table:orders\|references\|table:users#user_id` | `column: user_id`, `references: users.id`, `on_delete: cascade`, `via: convention` | `database/migrations/2026_01_01_000002_create_orders_table.php:13` |
| `table:order_items\|references\|table:orders#order_id` | `column: order_id`, `references: orders.id`, `on_delete: cascade`, `via: convention` | `database/migrations/2026_01_01_000003_create_order_items_table.php:13` |
| `table:order_items\|references\|table:products#product_id` | `column: product_id`, `references: products.id`, `via: convention` | `database/migrations/2026_01_01_000003_create_order_items_table.php:14` |

### `dispatches` (4) — service / job → event, job, notification, mailable

| id | meta | evidence |
|---|---|---|
| `service:App\Services\OrderService\|dispatches\|event:App\Events\OrderPlaced#create>` | `from_method: create`, `via: event-helper` | `app/Services/OrderService.php:24` |
| `service:App\Services\OrderService\|dispatches\|job:App\Jobs\SendReceiptJob#create>handle` | `from_method: create`, `method: handle` | `app/Services/OrderService.php:31` |
| `service:App\Services\OrderService\|dispatches\|notification:App\Notifications\OrderConfirmed#create>` | `from_method: create`, `via: notify` | `app/Services/OrderService.php:33` |
| `job:App\Jobs\SendReceiptJob\|dispatches\|mailable:App\Mail\OrderReceipt#handle>` | `from_method: handle`, `via: mail-facade` | `app/Jobs/SendReceiptJob.php:20` |

The job edge carries `method: handle` so a trace continues into the job's
`handle()` (schema section 9).

### `listens` (1) — listener → event

| id | meta | evidence |
|---|---|---|
| `listener:App\Listeners\SendInvoiceListener\|listens\|event:App\Events\OrderPlaced#>handle` | `method: handle`, `via: type-hint` | `app/Listeners/SendInvoiceListener.php:10` |

Found by event discovery (the `OrderPlaced` type-hint on `handle`); nothing is
registered by hand.

### `schedules` (1) — scheduler → command

| id | meta | evidence |
|---|---|---|
| `scheduler:schedule\|schedules\|command:orders:prune` | `frequency: daily` | `routes/console.php:5` |

### `requests_external` (1) — service → external_api

| id | meta | evidence |
|---|---|---|
| `service:App\Services\OrderService\|requests_external\|external_api:payments.example.com#create>` | `from_method: create`, `http_method: POST`, `url: https://payments.example.com/v1/charges` | `app/Services/OrderService.php:26` |

---

## Must NOT be emitted

A scan that emits any of these loses precision.

- **No edge from validation rules.** `exists:products,id` in `StoreOrderRequest`
  is not a read; schema v1 has no `form_request` → table edge.
- **No `reads` for route-model binding.** `ProductController@show(Product $product)`
  touches no query in code; only the type-hint exists.
- **No node for the abstract base `Controller`**, and no `authorized_by` from the
  `AuthorizesRequests` trait itself.
- **No `HEAD`** in any route id, no `/up` health route (`withRouting` has no `health:`),
  no `create`/`store`/`edit`/`update`/`destroy` product routes (`only()` excludes them).
- **No ui_element** for `@yield`, `@section`, `@csrf`, the text `<input>`, the
  `<form>` tag on its own, or the `<label>`.
- **No edge from the listener** to anything: it only logs (`Log::info` is not an
  external API). The job's only edge is the mail it sends.
- **No `requests_external`** for `response()->json(...)` in the `/health` closure,
  and no `renders` from it (it returns JSON, not a view).
- **No `relates_to` between tables.** Foreign keys are `references` edges.
- **No `writes` to `OrderItem`** — nothing in the code creates order items.
- **No `inferred` edges at all.** Everything in this app is statically explicit.
