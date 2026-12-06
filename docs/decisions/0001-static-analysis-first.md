# 0001. Static analysis with evidence, not AI guessing or runtime tracing

- Status: Accepted
- Date: 2026-12-06

## Context

Mapit must show how a Laravel app is wired, from a button in a Blade view down
to the database table it writes. There are three ways to get that wiring:

1. **Ask an AI** to read the code and describe the connections.
2. **Trace at runtime**: boot the app, hit routes or replay requests, record
   what gets called.
3. **Statically analyze** the source (PHP AST + Blade scanning) and follow
   Laravel conventions.

Users need to trust the map: they will use it to find what breaks when they
change a model or a route. And they must get it with one command, on any app,
without setup.

## Decision

Build the graph by static analysis (`nikic/php-parser` for PHP, a custom Blade
scanner for templates). Every edge records **evidence** (file, line, extractor)
and a **confidence** of `certain` or `inferred`. AI may later name or explain
nodes, or propose gap-filling edges, but those edges are always `inferred`.

### Why not AI guessing

- Not reproducible: two runs on the same code can disagree.
- Not verifiable: an edge without a file and line cannot be checked.
- Hallucinated edges are worse than missing ones — they destroy trust in the
  whole map.
- Needs network access and an API key, which breaks zero-config.

### Why not runtime tracing

- Requires booting the app with a working DB, queue, and env — breaks
  zero-config and can have side effects (writes, emails, external calls).
- Only sees the code paths that were exercised; untested branches vanish.
- Slow, and hard to run in CI or on a fresh checkout.

## Consequences

- Deterministic, fast, incremental (per-file hash cache), safe to run anywhere.
- Dynamic patterns (string-built class names, `app()->make($var)`, magic
  methods) cannot always be resolved: they become `inferred` edges or are
  skipped, never silently guessed.
- One read-only runtime exception is allowed: `php artisan route:list --json`,
  because route registration is too dynamic to reproduce reliably from source.
- Each new Laravel convention needs its own extractor and fixture tests.
