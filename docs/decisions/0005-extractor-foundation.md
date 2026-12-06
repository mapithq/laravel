# 0005. Extractor foundation

- Status: Accepted
- Date: 2026-12-06
- Builds on: [ADR 0001](0001-static-analysis-first.md), [ADR 0003](0003-graph-data-layer.md)

## Context

The first extractor is next. Without shared plumbing, each extractor would decide
for itself which files to read, how to parse them and whether it applies to the
app, and they would disagree. The plumbing has to stay zero-config and static.

## Decision

1. **Stack detection reads manifests only.** `composer.json`, `composer.lock` and
   `package.json`, nothing else. `composer.lock` wins for the Laravel version
   because it is exact; without it the constraint is kept as written and its
   lowest major is used (`^11.0||^12.0` is 11), the conservative choice for
   "which features can I rely on".
2. **Detection never throws.** A missing or malformed manifest is treated as
   empty. One broken `package.json` must not stop a scan.
3. **Fixed scan roots and a hard-coded ignore list.** `routes/`, `app/`,
   `database/migrations/` and `resources/views/`; directories named `vendor`,
   `node_modules`, `storage` or `.git` are skipped at any depth. There is no
   config, per principle 1. Trade-off: `resources/views/vendor` (published
   package views) is skipped too. They are not the app's own UI, so this is
   accepted for now.
4. **Symlinks are not followed.** A scan stays inside the app and cannot loop;
   a symlinked file or directory is invisible to extractors.
5. **Paths are relative, `/`-separated and sorted bytewise,** so everything that
   derives from them (evidence, node order) is deterministic, like `JsonWriter`.
   `read()` and `path()` reject absolute paths and `..`.
6. **One shared parser, names always fully qualified.** `NameResolver` runs on
   every parsed file with `preserveOriginalNames`, so extractors compare
   `App\Services\OrderService`, never `OrderService`, and can still show the
   spelling from the source.
7. **Parsing never throws.** Syntax errors are collected and returned next to the
   recovered AST (`ParsedFile`). Deciding what to do with an error is the
   caller's job, not the parser's.
8. **The contract is two methods:** `supports(Stack): bool` and
   `extract(ProjectFiles, Graph): void`. Extractors write only through
   `Graph::addNode()` / `addEdge()`, which merge duplicates, so they need no
   ordering or coordination.

## Alternatives considered

- **Detect the stack by scanning code** (`use Livewire\...`). Slower and wrong for
  dependencies that are installed but unused. Manifests are the declared intent.
- **Configurable paths and ignore list.** Violates zero-config; the Laravel
  layout is conventional enough.
- **Follow symlinks.** Risk of loops and of reading outside the project.
- **Let the parser throw and catch per extractor.** Every extractor would repeat
  the same handling and one forgotten `try` would abort a scan.

## Consequences

- Extractors are small: take `ProjectFiles`, parse, add nodes and edges.
- Apps with non-standard layouts (modules outside `app/`) are not covered until
  there is a reason to widen the roots.
- Parse errors are not reported anywhere yet; surfacing them is a job for
  `ScanCommand` once it runs extractors.
