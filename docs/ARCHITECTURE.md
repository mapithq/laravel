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
| `src/Detect/` | Stack detection |
| `src/Extractors/` | One class per layer, implements `Extractor` |
| `src/Resolve/` | Cross-extractor name resolution |
| `src/Cache/` | Per-file content-hash cache |
| `src/Output/` | JSON + HTML writers |
| `resources/viewer/` | Viewer source (vanilla JS + inlined Cytoscape.js), built into one HTML template |
| `tests/Fixtures/apps/` | Small fake Laravel apps used as extractor input |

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
