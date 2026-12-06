# Architecture

Mapit statically analyzes a Laravel app and builds a "living map":
UI element → route → controller → FormRequest → service → model → table,
plus events, jobs, policies and external calls. Output is a graph JSON and a
self-contained HTML viewer, written to `storage/mapit/` only.

## Pipeline

```
mapit:scan
  └─ Detect\StackDetector      composer.json / package.json → enabled extractors
  └─ Extractors\*              one per layer; pure: parsed files in → nodes/edges out
  └─ Resolve\Resolver          links names to nodes (route name → route → action)
  └─ Graph\Graph               pure data: Node, Edge, Evidence, Confidence
  └─ Output\JsonWriter / HtmlWriter   → storage/mapit/
```

`Cache\FileHashCache` sits in front of the extractors: a file is re-parsed only
when its content hash changes.

## Folders

| Path | Role |
|---|---|
| `src/Commands/` | `ScanCommand` (`php artisan mapit:scan [--json] [--open]`) |
| `src/Graph/` | Graph value objects, no I/O |
| `src/Detect/` | Stack detection (`StackDetector`, `Stack`, `FrontendTool`) |
| `src/Support/` | Shared plumbing for extractors: `ProjectFiles`, `PhpParserFactory`, `ParsedFile` |
| `src/Extractors/` | One class per layer, implements `Extractor` |
| `src/Resolve/` | Cross-extractor name resolution |
| `src/Cache/` | Per-file content-hash cache |
| `src/Output/` | JSON + HTML writers |
| `resources/viewer/` | Viewer source (vanilla JS + inlined Cytoscape.js), built into one HTML template |
| `tests/Fixtures/apps/` | Small fake Laravel apps used as extractor input |
| `tests/Fixtures/stacks/` | Manifest-only folders (`composer.json` / `composer.lock` / `package.json`) for stack detection tests |

## Graph data layer (`src/Graph`, `src/Output`)

Implements [graph-schema.md](graph-schema.md). No I/O except `JsonWriter`.

| Class | Role |
|---|---|
| `NodeType`, `EdgeType`, `Confidence` | Backed enums. `EdgeType::allowedFrom()/allowedTo()` encode the edge catalogue (schema section 8). |
| `Evidence` | `file`, `line`, `extractor`, `snippet` (normalised: one line, collapsed whitespace, max 120 chars). |
| `Node`, `Edge` | `final readonly` value objects. Constructors validate the schema invariants (id prefix equals type, `file`/`line` null together, at least one evidence, edge endpoints allowed by the catalogue). `mergeWith()` returns a new object. `Edge::id()` is derived (`from\|type\|to[#from_method>method]`), never stored. |
| `Precedence`, `Merge` | Extractor precedence and the shared merge rules (deep-merge `meta`, union and dedupe evidence). |
| `Graph` | The only mutable class. `addNode()` / `addEdge()` merge by canonical id as they go, so extractors never coordinate. `nodes()` / `edges()` come back sorted by id. |
| `Output\JsonWriter` | Deterministic JSON (sorted ids, evidence and object keys, 2-space indent, trailing newline), written atomically. |

How merging behaves:

- Class-keyed ids (`model`, `service`, `controller_action`, ...) match case-insensitively; the **defining** node's casing is kept (a node with a `file` beats a pure reference, ties go to extractor precedence).
- Same-id edges merge evidence, `meta` and confidence (`certain` wins). Two calls through different methods have different edge ids, so they stay two edges.
- Lists inside `meta` are merged as scalars (the winner's list is kept); only associative arrays are deep-merged.
- Resolving `route:?:name` placeholders belongs to the `Resolver`, not to `Graph`.

`tests/Unit/Output/JsonWriterTest.php` parses the example in section 12 of the schema doc and checks the writer reproduces it byte for byte, so the doc and the code cannot drift apart.

## Extractor foundation (`src/Detect`, `src/Support`, `src/Extractors`)

What every extractor is built on. All of it is read-only and static: it opens
files, it never boots or executes the scanned app. See
[ADR 0005](decisions/0005-extractor-foundation.md).

| Class | Role |
|---|---|
| `Detect\StackDetector` | `detect($root): Stack`. Reads `composer.json`, `composer.lock` and `package.json` only. Missing or malformed files count as empty, so detection never throws. |
| `Detect\Stack` | `final readonly`: `laravelVersion` (exact from the lock, else the constraint), `laravelMajor` (lowest major of the constraint), `hasLivewire`, `hasFilament`, `hasInertia`, `hasVue`, `hasReact`, `frontendTool` (`FrontendTool`: `vite` > `mix` > `webpack` > `none`). |
| `Support\ProjectFiles` | `ProjectFiles::for($root)`. `routes()`, `app()`, `migrations()` (`*.php`), `views()` (`*.blade.php`), `all()`; plus `read()` / `path()` that refuse to leave the root. Relative `/` paths, sorted bytewise, listed once and cached. Skips `vendor`, `node_modules`, `storage`, `.git` at any depth; never follows symlinks. |
| `Support\PhpParserFactory` | One shared `nikic/php-parser` instance. `parse($code): ParsedFile` runs `NameResolver`, so every name is fully qualified and class-likes carry `namespacedName` (the spelling in the source stays in the `originalName` attribute). Syntax errors are collected, not thrown: a file yields its errors plus the recovered AST. |
| `Extractors\Extractor` | The contract: `supports(Stack): bool` and `extract(ProjectFiles, Graph): void`. Extractors read only through `ProjectFiles`, write only through `Graph::addNode()` / `addEdge()`, and never call each other. |

`tests/ArchTest.php` enforces that classes in `Extractors` implement `Extractor` and that
`Detect` / `Support` use no Laravel facades or contracts.

## Fixtures and ground truth (`tests/Fixtures/apps/`)

Each fixture is a small fake Laravel app (plain files, no `vendor/`) used only as
extractor input. Next to it, `EXPECTED.md` lists every node and edge a perfect
scan must produce, plus a "must NOT be emitted" list. It is the accuracy contract:
extractor tests compare their output to it by id and confidence. See
[ADR 0004](decisions/0004-fixture-ground-truth.md).

| Fixture | Covers |
|---|---|
| `shop` | Every node and edge type of schema v1, all `certain`: named/grouped/resource/invokable/closure/api routes, FormRequest, service with event + job + HTTP call, policy via `authorize()` and `@can`, model relations, migrations with foreign keys, Blade `@extends`/`@include`/links/forms. |

Guards: `pint.json` excludes `tests/Fixtures` (formatting would shift lines),
`composer.json` keeps the fixtures out of the classmap, and
`tests/Unit/Fixtures/ShopFixtureTest.php` checks the fixture parses and that every
`file:line` in `EXPECTED.md` points at a real line.

## Rules every edge follows

- Carries **evidence**: file, line, extractor name.
- Carries **confidence**: `certain` (explicit in code) or `inferred`.
- Patterns that cannot be resolved statically become `inferred` edges or are skipped — never silent guesses.

Node and edge types are listed in `CLAUDE.md`; the JSON format, ID rules and
merge rules are specified in [graph-schema.md](graph-schema.md)
([ADR 0002](decisions/0002-graph-schema.md)).

## Constraints

- Zero-config: no config file, no annotations, no changes to user code.
- Static analysis only: never boots HTTP, never hits the DB, never runs user
  code paths. Reading `route:list --json` is the one allowed exception.
  See [ADR 0001](decisions/0001-static-analysis-first.md).
- Supports PHP 8.3+, Laravel 11–13.
