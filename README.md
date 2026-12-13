# Mapit

[![Tests](https://github.com/mapithq/mapit-laravel/actions/workflows/run-tests.yml/badge.svg)](https://github.com/mapithq/mapit-laravel/actions?query=workflow%3Arun-tests+branch%3Amain)

Open-source tool that maps a Laravel app: every button traced to its route, controller, model and table.

![The Mapit viewer tracing the "Confirm order" button of a demo shop app: it submits to POST /shop/orders, which OrderController@store handles, validated by StoreOrderRequest, through OrderService, to the Order model and the orders table.](docs/images/viewer-trace.png)

*The viewer, tracing the "Confirm order" button of a demo shop app down to the `orders` table. Every step shows the file and line it came from.*

## Install

```bash
composer require --dev mapithq/mapit-laravel
```

PHP 8.3+ and Laravel 11, 12 or 13. There is nothing to publish or configure.

## Use

Three commands. The samples below come from a small demo shop app (an `Order`
model, a checkout form, a few routes), not from a real project. Output is trimmed.

### Map the app

```bash
php artisan mapit:scan --open
```

```
+-------------------+-------+
| Node type         | Nodes |
+-------------------+-------+
| controller_action | 11    |
| form_request      | 1     |
| model             | 4     |
| route             | 11    |
| table             | 11    |
| ui_element        | 5     |
| ...               |       |
| Total             | 61    |
+-------------------+-------+

   WARN  Problems: 0 high, 0 medium, 1 low. Run `php artisan mapit:doctor` or open the viewer's Problems tab.

   INFO  Scanned 34 files in 87 ms → storage/mapit/graph.json.

  Viewer: storage/mapit/index.html
```

`index.html` is the interactive map shown above. It is one file and works offline.

### Ask what a change would affect

```bash
php artisan mapit:impact orders   # a table, class, route name or file
```

```
  Impact of orders: 1 page, 1 UI element, 1 route

  Page checkout  resources/views/checkout.blade.php:1
    Confirm order  resources/views/checkout.blade.php:14
      → POST /shop/orders → OrderController@store → OrderService::create() → writes Order → orders
```

### Find likely problems

```bash
php artisan mapit:doctor
```

```
   LOW  orphaned_route routes/web.php:11
    GET /health (health) is not linked, submitted to or redirected to from anywhere in the app.
    Fix: If only outside callers use it (bookmarks, emails, webhooks), leave it. Otherwise remove the route and its action.

   WARN  0 high, 0 medium, 1 low. Nothing high severity.
```

`mapit:doctor` exits with code 1 when it finds a high severity problem, so it can
run in CI. These are static findings: check before you delete anything.

More in [Getting started](https://docs.mapithq.com/getting-started/installation/).

## Why

You open an app you did not write, or one you wrote a year ago. What happens when
someone clicks "Cancel order"? Which pages break if you change the `orders` table?

Mapit reads your code and draws the whole path:

```
button → route → controller → FormRequest → service → model → table
```

plus events, jobs, policies and calls to external APIs. No config, no annotations,
no changes to your code, and nothing leaves your machine.

## How it works

**Evidence first.** Mapit is static analysis, not guesswork:

1. It parses your PHP, Blade, migrations and Inertia pages, and reads your route
   list.
2. Each layer adds what it finds to one graph.
3. Names are then linked: `route('orders.store')` → the route → its controller
   method.

Every link carries its **evidence** (file and line) and a **confidence**:
`certain` if it is written in your code, `inferred` if Mapit had to interpret it.
If it cannot tell, it adds no link.

It never sends a request to your app or queries your database, and it writes only
to `storage/mapit/`. See [privacy](https://docs.mapithq.com/how-it-works/privacy/).

## What it understands

| Area | Support |
|---|---|
| Routes, controllers, FormRequests, middleware | Yes |
| Services, interfaces bound to implementations | Yes |
| Eloquent models and relations, migrations | Yes |
| Policies, `can:` and Spatie roles and permissions | Yes |
| Events, listeners, jobs, notifications, mailables, scheduler | Yes |
| External APIs (HTTP client, Guzzle, Stripe, Twilio, AWS, S3) | Yes |
| Blade views, components, links and forms | Yes |
| Inertia with Vue | Yes |
| Inertia with React or Svelte | experimental (tested on fixtures only) |
| Filament 3+ panels | Yes |
| Livewire | Partial: page components yes, `wire:click` not linked |

## Limitations

- **Static only.** Route names, view names or classes built at run time are not
  followed.
- Inline `$request->validate()`, calls on `auth()->user()` and queries through a
  relation give no link yet.
- Service nodes are per class, so a service can show more than the one method you
  followed.
- Front ends that call your API with `fetch` or Axios, outside Inertia, are not
  mapped.
- Every run scans the whole app; there is no cache yet.
- [Accuracy](https://docs.mapithq.com/accuracy/numbers/) is measured on test fixtures, not on a large sample
  of real apps. The React and Svelte readers have not been measured on a real app.
- The viewer file contains your app's absolute path and source snippets. Do not
  publish it.

The full list is in [known issues](https://docs.mapithq.com/accuracy/known-issues/).

## Roadmap

Planned, in no promised order:

- Link Livewire actions to component methods.
- Read inline validation, relation queries and authenticated-user calls.
- Cache by file hash so only changed files are parsed again.
- A shareable report with paths and snippets removed.
- `Gate::define` and role checks written in PHP.

## Documentation

[Getting started](https://docs.mapithq.com/getting-started/installation/) ·
[Graph schema](https://docs.mapithq.com/reference/graph-schema/) ·
[Accuracy](https://docs.mapithq.com/accuracy/numbers/) ·
[FAQ](https://docs.mapithq.com/project/faq/) ·
[Privacy](https://docs.mapithq.com/how-it-works/privacy/)

Website: [mapithq.com](https://mapithq.com)

## Contributing

See [CONTRIBUTING](CONTRIBUTING.md). Changes are listed in the
[CHANGELOG](CHANGELOG.md).

## License

The MIT License (MIT). See [License File](LICENSE.md).
