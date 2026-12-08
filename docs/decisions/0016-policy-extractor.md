# 0016. Policies govern models

- Status: Accepted
- Date: 2026-12-08
- Builds on: [ADR 0007](0007-controller-extractor.md)

## Decision

- A new edge, `governs` (policy to model), additive to schema v1.
- A policy is a class registered in `$policies` / `Gate::policy()`, or a concrete
  class in a `Policies` namespace. The `Policy` suffix alone is not enough
  (`RetryPolicy` is not authorization).
- Registration wins. Otherwise the model is found by the naming convention, and
  only when it is a model whose own policy lookup returns this class.
- Traces do not follow `governs`: authorizing an action does not touch the model.

## Consequences

- `#[UsePolicy]`, `Gate::guessPolicyNamesUsing()` and `Gate::define()` are not read.
- Abilities from traits are not listed.
