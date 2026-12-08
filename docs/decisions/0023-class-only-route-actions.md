# 0023. Routes that name only a class

- Status: Accepted
- Date: 2026-12-08
- Builds on: [ADR 0006](0006-route-sources.md)

## Context

`Route::get('/x', Foo::class)` runs `Foo::__invoke`. For a full-page Livewire
component that method comes from a trait in `livewire/livewire`, so the runtime
reader located the route there and marked the app's own page as a package route.

## Decision

- A class-only action is located at its class when `__invoke` is declared elsewhere.
- A Livewire component is a `component` action: no `controller_action`, the route
  `renders` `page:livewire::<FQCN>`.
- The router knows this by `is_subclass_of`; the static reader by the first parent
  outside the app (`Livewire\Component`, Volt, or a Filament page base).

## Consequences

- A component behind an unknown package base class is only recognised in runtime mode.
- Named methods inherited from a package (`[Controller::class, 'login']` from a
  trait) are still located in the package.
