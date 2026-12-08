# 0017. "View as role" dims, never hides, and only on certain facts

- Status: Accepted
- Date: 2026-12-08
- Builds on: [ADR 0013](0013-html-viewer.md), [ADR 0015](0015-route-access.md)

## Decision

- A route is closed to a role only by a `certain` rule: `guest` for any named role,
  a `role` list that omits it, and for guests anything that needs a login.
  Permissions and abilities never close a route to a named role: which role holds
  them is in the database.
- Dimmed means some route reaches the node over `certain` edges and none that is
  open to the role does. What no route reaches is left as it is.
- The viewer says the result is static and approximate whenever the filter is on.

## Consequences

- The estimate errs towards showing too much as reachable.
- Guards and roles with the same name are not told apart.
