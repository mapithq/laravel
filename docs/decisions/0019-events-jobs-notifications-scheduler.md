# 0019. Events, jobs, notifications and the scheduler

- Status: Accepted
- Date: 2026-12-08
- Builds on: [ADR 0007](0007-controller-extractor.md)

## Decision

- Listeners come from three places. `$listen` and `Event::listen()` are read first;
  discovery (`handle*` / `__invoke` type-hints in a `Listeners` namespace) does not
  repeat them, so `meta.via` names the explicit registration.
- Sending is found by `MethodAnalyzer`, like events and jobs, so any actor gets the
  `dispatches` edge. `->notify()` is recognised by the class sent, not the receiver.
  Only classes the app declares as notifications or mailables count.
  A named constructor (`X::paid($order)`) counts when its return type is `self`,
  `static` or `X`.
- Listeners and jobs are analysed like actions (`ChainWalker`), so their writes,
  calls and dispatches continue the chain.
- The schedule is one `scheduler` root. Closures and `exec` have no node and are
  listed in its `meta.tasks`.
- A scheduled command name the app does not declare gets a node with no file; it is
  not claimed to be a package's.

## Consequences

- Notifications and mailables are their own node types.
- A listener's event is whatever its first parameter says, as in Laravel's discovery.
