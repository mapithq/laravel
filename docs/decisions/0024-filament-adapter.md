# 0024. Filament adapter

- Status: Accepted
- Date: 2026-12-08
- Builds on: [ADR 0023](0023-class-only-route-actions.md), [ADR 0007](0007-controller-extractor.md)

## Decision

- Panels and resources are their own node types; a Filament page is a Livewire page.
- Routes are rebuilt from the panel, with the ids and names Filament gives the router,
  so a static scan has them and a runtime scan merges with them.
- An action is a `ui_element` that `triggers` a `controller_action`; its closure is
  followed like a controller body, with the class it is written in as `$this`.
- Create and edit pages get a save form. Without an override the model write is
  Filament's behaviour (`meta.via: convention`); an overridden
  `handleRecordCreation` / `handleRecordUpdate` is read instead, plus the convention
  write if it calls the parent.
- Permissions follow Filament's default (ask the model's policy). An overridden
  `canX()` removes that edge, and an ability the policy does not declare has none.

## Consequences

- Names computed at runtime (action, field, slug) are skipped, not guessed.
- What is not read yet is listed in `docs/known-issues.md` (F1 to F5).
