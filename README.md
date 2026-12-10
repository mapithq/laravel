# Mapit — a zero-config living map of your Laravel app

[![Tests](https://github.com/mapithq/laravel/actions/workflows/run-tests.yml/badge.svg)](https://github.com/mapithq/laravel/actions?query=workflow%3Arun-tests+branch%3Amain)

Mapit statically analyzes your Laravel app and maps how it fits together:
UI element → route → controller → FormRequest → service → model → table, plus
events, jobs, policies and external calls. Every link carries evidence (file and
line). The result is a graph JSON and a self-contained interactive HTML viewer.

No config, no annotations, no changes to your code. Mapit never boots HTTP or
touches your database, and writes only to `storage/mapit/`, which it keeps out of
git with its own `.gitignore`.

> Status: early development.

## Requirements

PHP 8.3+, Laravel 11, 12 or 13.

## Installation

```bash
composer require --dev mapithq/laravel
```

## Usage

```bash
php artisan mapit:scan          # graph.json + index.html in storage/mapit/
php artisan mapit:scan --json   # print the stats as JSON instead of tables
php artisan mapit:scan --open   # open the viewer when done

php artisan mapit:doctor        # list likely problems; exits 1 if one is high severity
php artisan mapit:doctor --json --severity=medium

php artisan mapit:impact "App\Models\Order"   # what depends on this?
php artisan mapit:impact orders               # a table, route name or file works too
```

`mapit:doctor` reports links and forms that name a missing route (high), forms
without `@csrf`, a route left out of the `auth` its sibling routes have, missing
views, models without a migration (medium), and routes nothing links to,
controller methods no route calls and tables no model uses (low). Each problem
has a `file:line` and a suggested fix. They are static guesses: check before
deleting anything. The viewer shows the same list in its Problems tab.

`mapit:impact` walks the map backwards from a class, `Class@method`, model, table,
route name or file, and lists every page, button and route that depends on it, with
the chain that connects them. `--json` prints it for scripts; `--certain` follows
only links that are explicit in the code. In the viewer, select anything and press
**What depends on this?**

`index.html` is the viewer: one file that works offline. "Open in editor" links
use VS Code; add `?editor=phpstorm` or `?editor=cursor` to the address to change
that, and `?dir=rtl` to mirror the layout. The file contains your app's absolute
path (for those links), so remove it before sharing the file.

## Development

```bash
composer test      # Pest
composer format    # Pint
```

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) and [docs/decisions/](docs/decisions/).

## Changelog

See [CHANGELOG](CHANGELOG.md).

## License

The MIT License (MIT). See [License File](LICENSE.md).
