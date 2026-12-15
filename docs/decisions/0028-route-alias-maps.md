# 0028. Route alias maps

Status: accepted

## Context

Some apps give the client short route names and keep the table in PHP (for example
`ShopRoutes::EXPOSED`, `'orders.approve' => 'web.orders.approve'`, `'start' => 'welcome'`).
ADR 0027 matches a script name by the end of the route name, but that fails when two routes end
alike (`web.` and `api.v1.orders.approve`) and when the alias is not a suffix at all (`start`).
18 references stayed `route:?:` placeholders on a real app.

## Decision

- `Resolve\RouteAliases` finds, in `app/**.php`, a literal array of string keys to string values
  with at least 3 entries where at least 80% of the values are names of routes in the scan. It
  is read as text and AST; nothing runs. A list of labels, or an array with a computed entry, is not one.
- The Resolver looks a script placeholder (`suffix`) up in that map when no route has the name
  whole, before the suffix rule. Exactly one route must carry the target name.
- The edge is `inferred` with `meta.resolved_by = alias`, and carries a second evidence line: the
  map's file and line (extractor `RouteAliases`). Inferred, not certain: that the array is the
  client's table is a guess from its shape, even though each entry is plain in the code.

## Consequences

- On a real app, unresolved references fall from 18 to 2 (both are `route(`a.${name}`)` calls built at
  run time). Edge counts are unchanged; 85 edges now reach a real route.
- An app that serves the table from config or a helper function is not covered.
