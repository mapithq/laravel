# 0018. Spatie Blade conditions are requirements on elements

- Status: Accepted
- Date: 2026-12-08
- Builds on: [ADR 0012](0012-blade-extractor.md), [ADR 0017](0017-view-as-role.md)

## Decision

- `@role`, `@hasrole`, `@hasanyrole`, `@hasallroles`, `@hasexactroles` and
  `@haspermission`, with their `@unless`, `@else` and `@end` forms, put
  `meta.access` rules on the elements and includes inside them.
- No new node or edge: there is no role node to point at.
- An `@else` branch carries the negation of every earlier condition.
- A name that is not a literal gives an `inferred` rule, which "View as" ignores.
- "View as X" means a user whose only role is X, so `@hasallroles` with a second
  role closes.

## Consequences

- `@haspermission` never dims for a named role; it does for guests.
- `@else` after `@can` or `@auth` is still not applied by "View as".
