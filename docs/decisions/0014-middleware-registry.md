# 0014. Middleware aliases and groups are read statically

- Status: Accepted
- Date: 2026-12-08
- Builds on: [ADR 0006](0006-route-sources.md)

## Context

A route only names its middleware. To say who can reach a route, Mapit needs the
class behind an alias and the members of a group.

## Decision

- `Middleware\MiddlewareRegistry` reads `withMiddleware()` in `bootstrap/app.php`
  on top of the framework's own defaults, or `app/Http/Kernel.php` when the app
  does not use `Application::configure()`. It does not ask the booted router, so
  runtime and static scans agree.
- Group changes are replayed in the framework's order (replace, remove, prepend,
  append), not the order written.
- A value that is not a literal is left out and the group is marked `partial`.
- A name that is a registered group gets the id `middleware:group:<name>`, as the
  schema says, also in static scans.

## Consequences

- Aliases a package registers from its service provider have no `class`.
- `FrameworkMiddleware` has to follow the framework when its defaults change.
- Global middleware and priority are not modelled.
