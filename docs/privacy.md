# Privacy

**Your code never leaves your machine.** Mapit has no AI features, no account, no
telemetry and makes no network requests. It reads your files and writes its
output to your disk.

## What Mapit reads

- PHP files, Blade views, migrations and front-end pages of your app, and
  `composer.json`, `composer.lock`, `package.json` and language files.
- It skips `vendor/`, `node_modules/`, `storage/` and `.git/`, and does not follow
  symlinks.
- It reads the names of the keys in `config/services.php`. It never evaluates
  `env()`.

## What Mapit runs

Mapit is an artisan command, so running it boots your application the way any
artisan command does, including your service providers. Whatever they do at boot
still happens. Mapit then reads the route list from the router. It sends no HTTP
request to your app, runs no database query and calls none of your controllers,
jobs or models.

It starts two programs, each only when you ask: your system's file opener with `--open`, and with `--host` your own
`php artisan`, once per host, which boots your application as for that host. A small Mapit file is prepended to that
process to set the host; it then loads the `auto_prepend_file` you already had, if any. Whatever your app does at
boot for that host happens.

## What Mapit writes

Only `storage/mapit/` (or the path you give with `--output`). It never edits your
files.

## Before you share the output

`graph.json` and `index.html` describe your app in detail. Treat them like source
code. They contain:

- file paths, class and method names, route URIs and middleware;
- table and column names, validation rules, roles and abilities;
- external hosts your app calls, and the names of related config keys;
- a snippet of source (one line, up to 120 characters) as evidence for each node
  and link. **A secret written literally in your code could appear in a snippet.**

`index.html` also contains your app's **absolute path**, used for the "Open in
editor" links, which usually includes your user name. `graph.json` does not.

There is no "safe to share" export yet.
