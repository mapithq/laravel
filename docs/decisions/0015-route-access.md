# 0015. Roles and abilities come from the middleware class

- Status: Accepted
- Date: 2026-12-08
- Builds on: [ADR 0014](0014-middleware-registry.md)

## Decision

- `Middleware\AccessRules` turns a middleware into rules: `auth`, `guest`, `can`,
  `role`, `permission`, `role_or_permission`. All rules of a route are required;
  the names inside one rule are alternatives.
- The class decides, following an app class to its parents. A name such as `role`
  with no known class gives an `inferred` rule.
- `meta.roles` / `meta.abilities` on a route list names from `certain` rules only.
- `can:ability,Model::class` links the route to the policy (`certain`);
  `can:ability,param` guesses the model from the name (`inferred`).

## Consequences

- Custom role middleware with its own logic is not understood.
- `Gate::define` abilities have no policy to point at.
- `withoutMiddleware()` naming one member of a group does not remove that member's rule.
