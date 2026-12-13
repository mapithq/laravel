# Getting started

## Requirements

- PHP 8.3 or newer
- Laravel 11, 12 or 13

## Install

```bash
composer require --dev mapithq/mapit-laravel
```

There is nothing to publish or configure. The service provider is discovered
automatically.

## Scan your app

```bash
php artisan mapit:scan --open
```

This writes two files to `storage/mapit/` and opens the second one:

| File | What it is |
|---|---|
| `graph.json` | The map as data ([schema](graph-schema.md)) |
| `index.html` | The viewer: one file that works offline |

Mapit also puts a `.gitignore` in that folder so neither file gets committed.

| Option | Effect |
|---|---|
| `--open` | Open the viewer when the scan is done |
| `--json` | Print the stats as JSON instead of tables |
| `--output=path/graph.json` | Write elsewhere; `index.html` goes next to it. Mapit adds no `.gitignore` outside `storage/mapit/` |

## Read the viewer

- The **tree** lists your pages. Layouts and components are grouped separately.
- The **graph** shows what is around the thing you selected.
- **Trace** follows one button or form down to the tables it touches.
- **What depends on this?** walks the other way.
- **View as role** dims what a role cannot reach. It is an estimate from your
  middleware, policies and Blade directives.
- The **Problems** tab lists what `mapit:doctor` finds.

A solid link is `certain`: it is explicit in your code. An `inferred` link is
Mapit's best reading of something not spelled out. Every link shows the file and
line it came from.

"Open in editor" links use VS Code. Add `?editor=phpstorm` or `?editor=cursor` to
the viewer's address to change that, and `?dir=rtl` to mirror the layout.

## Find likely problems

```bash
php artisan mapit:doctor
php artisan mapit:doctor --severity=medium
php artisan mapit:doctor --json
```

| Severity | Examples |
|---|---|
| high | A link or form names a route that does not exist |
| medium | A form without `@csrf`; a route missing the `auth` its sibling routes have; a missing view; a model without a migration |
| low | A route nothing links to; a controller method no route calls; a table no model uses |

The command exits with code 1 when a high severity problem exists, so you can run
it in CI. These are static findings: check before you delete anything.

## Ask what a change would affect

```bash
php artisan mapit:impact "App\Models\Order"
php artisan mapit:impact "App\Services\OrderService@place"
php artisan mapit:impact orders                # a table
php artisan mapit:impact orders.store          # a route name
php artisan mapit:impact app/Models/Order.php  # a file
```

You get every page, button and route that depends on the target, with the chain
that connects them. `--certain` follows only explicit links; `--json` is for
scripts. If a short name matches several things, Mapit lists them and asks for the
full class name.

## If something is missing

- **"Routes were read in static mode"**: Mapit could not read your router, so it
  parsed `routes/*.php` instead. The reason is printed under the warning. Package
  routes are missing in this mode.
- **"N reference(s) could not be resolved"**: the viewer lists each one and where
  it is.
- Some patterns are not read yet. See [known issues](known-issues.md) and the
  [FAQ](faq.md).
