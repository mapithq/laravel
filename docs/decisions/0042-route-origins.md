# 0042. Route origins and routes that depend on the host

Status: accepted (the `--host` part; route origin tracing and the static fallback are added with their code)

## Context

Some apps load a route file only when the request host matches a domain, for example `if (request()->getHost() ===
config('shop.panel_host'))` in a route service provider. Under artisan the host is `localhost`, so the file is never
loaded and a runtime scan misses its routes. In one real app a runtime scan found a handful of its several hundred
admin routes, and a few hundred links became placeholders.

The command cannot fix this itself: route files load while the application boots (`RouteServiceProvider` loads them in
a `booted()` callback), before `handle()` runs.

## Spike (2026-12-16, Laravel 11.57.2, 12.77.0 and 13.47.0, the same result on all three)

A probe at the end of `routes/web.php`, run with `php artisan route:list`:

| Child process got | `request()->getHost()` | `$_SERVER['HTTP_HOST']` |
|---|---|---|
| nothing | `localhost` | unset |
| `HTTP_HOST`, `SERVER_NAME`, `HTTPS` in the environment | `localhost` | the host |
| `APP_URL` in the environment (`.env` has another value) | the host, and its scheme | unset |
| both | the host | the host |
| `-d auto_prepend_file=` setting `$_SERVER['HTTP_HOST']` | `localhost` | the host |
| both variables, config cached | `localhost` | the host |

- `SetRequestForConsole` (identical in the three versions) builds `request()` from `config('app.url')`, and
  `Request::create()` overwrites `HTTP_HOST` and `SERVER_NAME` inside that request. Only `APP_URL` changes `request()`.
  The process environment wins over `.env`.
- The PHP CLI puts environment variables into `$_SERVER`, so code that reads `$_SERVER['HTTP_HOST']` sees it without
  any prepend file.
- `-d auto_prepend_file=` replaces one that is already set. Herd sets one (its dump loader).

## Decision

- `mapit:scan --host=<host[:port]>` (repeatable, at most 5) with `--scheme=http|https` (default `http`). Runtime mode
  only.
- Each host gets one child process, `php artisan mapit:scan`, with `APP_URL`, `HTTP_HOST`, `SERVER_NAME`,
  `SERVER_PORT`, `REQUEST_SCHEME` and `HTTPS` in its environment. A second application in the same process is rejected:
  the two would share facades and static state.
- No prepend file. The plan had one; the spike shows the environment does the same, and passing `-d` would have
  replaced the user's own prepend file.
- The child is recognised by `MAPIT_HOST_RUN`, the file it writes its routes to, not by an option: there is nothing for
  a user to pass, and `--help` and the CLI reference stay as they are. A file, so that what the app prints while booting
  cannot corrupt the result.
- Values `.env` put into the parent's environment are removed from the child's, so it reads the file again and
  `${APP_URL}` inside it follows the new host.
- The parent merges routes by id: the plain run first, then each host in the order given. A route that only a host run
  loaded has `meta.read_with_host`. `metadata.scan_host` lists the hosts that were read and the scheme. No other value
  from the app or its environment is written; the host is the one the developer passed.
- A host run that fails is reported with the exception class and first line, the plain result is kept, nothing is
  retried, and the command exits 1.
- A warning says when the host could not work: routes cached, or `request()` in the child did not report the host
  (config cached, or `config/app.php` does not read `APP_URL`).

## Consequences

- A host run boots the app as a web request for that host would: boot code that needs a database or a request can
  fail. That is reported, not hidden.
- When two hosts load different files with the same method and URI, the first host's route is kept.
- `schema_version` stays 1.
