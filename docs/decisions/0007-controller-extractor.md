# 0007. Controller extractor: follow only what the code types

- Status: Accepted
- Date: 2026-12-07
- Builds on: [ADR 0002](0002-graph-schema.md), [ADR 0005](0005-extractor-foundation.md), [ADR 0006](0006-route-sources.md)

## Context

`RouteExtractor` ends at `controller_action`. The next layer is what an action does,
including what happens inside the services it calls.

## Decision

1. **Same actions, no coupling.** Both extractors ask `Routes\RouteSource` for route
   definitions; neither reads the other's output. Vendor actions are not analysed.
2. **Types come from the code only:** type-hints, promoted / typed / constructor-assigned
   properties, `new`, `app(X::class)`, and a variable assigned from a query that returns
   one model. A call on anything else is skipped.
3. **A class's kind comes from its declaration and ancestry** inside the app (model,
   form request, job, event, interface, service). Listeners, mailables, resources,
   exceptions, controllers and policies are not services.
4. **Read or write is a method-name list** (`Controllers\EloquentMethods`). Any write in a
   chain makes it a write; a static model method on neither list (and not a scope) is a
   `reads` marked `inferred`. After a single model comes back, an unlisted method is a
   relation and ends the chain.
5. **Depth `MAX_DEPTH = 3`** services below the action, walked level by level so each
   method is analysed at its shallowest depth and once, which also ends cycles. The call
   from the third service to a fourth is drawn; the fourth is not analysed.
   `$this->helper()` is part of the calling method and costs no depth.
6. **Interfaces** get a `calls` edge (`meta.interface`) and are not followed: the binding
   is not read. (Replaced by [ADR 0022](0022-interface-implementations.md).)
7. **Redirect names are resolved here**, from the same route definitions. An unknown
   literal name is a `route:?:<name>` placeholder (`inferred`).
8. **Policies:** `Gate::policy()` / `$policies` first, then the naming convention when the
   class exists. Otherwise no edge.
9. **External URLs:** a literal host is `certain`; `config()` / `env()` give an `inferred`
   `config:` / `env:` node; anything else is skipped.
10. **Page ids are `page:<view>`** (schema section 6), not `view:<view>`, so they merge
    with Blade's pages.
11. This extractor defines `controller_action` and `service` nodes; the rest are
    references for their own extractors to define.

## Consequences

Not covered yet: relation queries (`$user->orders()->create()`), service-container
bindings, `Gate::define` abilities,
`redirect(route('x'))`, `Bus::chain`, notifications and mail, and work inside jobs and
listeners (they are not followed).

## Amendment (2026-12-07, real-app smoke test)

`$action(...)` on a variable whose type is known (method injection, `new`, `app(X::class)`)
is now a `calls` edge to that service with `method: __invoke`, and the service's
`__invoke` is followed like any other method. Invokable actions injected into a
controller method were the controller → service link on a real app.
