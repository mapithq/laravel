# Mapit

[![Tests](https://github.com/mapithq/mapit-laravel/actions/workflows/run-tests.yml/badge.svg)](https://github.com/mapithq/mapit-laravel/actions?query=workflow%3Arun-tests+branch%3Amain)

**See what every button in your Laravel app actually does.**

You open an app you did not write, or one you wrote a year ago. What happens when
someone clicks "Cancel order"? Which pages break if you change the `orders` table?

One command answers both. Mapit reads your code and draws the whole path:

```
button → route → controller → FormRequest → service → model → table
```

plus events, jobs, policies and calls to external APIs. No config, no annotations,
no changes to your code, and nothing leaves your machine.

## Install

```bash
composer require --dev mapithq/mapit-laravel
```

PHP 8.3+ and Laravel 11, 12 or 13.

## Use

```bash
php artisan mapit:scan --open
```

That builds `storage/mapit/index.html`, an interactive map that works offline.

Two more questions you can ask:

```bash
php artisan mapit:impact orders   # what depends on this table, class, route or file?
php artisan mapit:doctor          # broken links, unprotected routes, dead code
```

More in [Getting started](https://docs.mapithq.com/getting-started/installation/).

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
