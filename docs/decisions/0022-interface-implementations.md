# 0022. Interface calls are followed to their implementations

- Status: Accepted
- Date: 2026-12-08
- Replaces decision 6 of [ADR 0007](0007-controller-extractor.md)

## Context

A call on an interface ended the chain, so the code behind it, such as a payment
adapter and its external calls, was missing from the graph.

## Decision

- The caller keeps its `calls` edge to the interface. The interface gets a `calls` edge to
  each implementation that has the called method (`meta.implementation`, `meta.via`). The
  hop costs no depth.
- Candidates come from the container bindings of the app's service providers: `bind`,
  `singleton`, `scoped` (and `…If`), `instance`, `$bindings`, `$singletons`, closures that
  build an implementation, and `when()->needs()->give()`.
- With no binding, or with one whose concrete cannot be read (`config(…)`), every
  instantiable app class that declares the interface (itself, through a parent or through
  a sub-interface) is a candidate.
- `certain` only for one candidate named by an unconditional, non-contextual binding.
  Everything else is `inferred`, including a lone implementer with no binding.
- A method whose declared return type is an app interface types its result, so
  `$this->registry->get($key)->collect()` is followed.
- A binding to a class outside the app is final: nothing is followed.

## Not covered

- Lists of classes in `config/` are not read: every class they could name already declares
  the interface. So a class that is disabled by configuration still appears, as `inferred`.
- Contextual bindings are not matched to their consumer: the edge starts at the interface.
- Providers outside `app/`, package bindings, `extend()` decorators, `@var` docblocks, and
  interfaces declared outside the app.
