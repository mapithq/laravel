# Changelog

All notable changes to `mapit` will be documented in this file.

## Unreleased

### Added
- `nikic/php-parser` ^5.10 dependency for PHP AST analysis.
- Folder layout from CLAUDE.md (`Graph`, `Detect`, `Extractors`, `Resolve`, `Cache`, `Output`, `resources/viewer`, `tests/Fixtures/apps`).
- `mapit:scan` command stub (`--json`, `--open`); no extraction yet.
- `docs/ARCHITECTURE.md` and ADR 0001 (static analysis first).
- Arch test guarding against database access from package code.
- Graph schema v1 (`docs/graph-schema.md`) and ADR 0002: node/edge shape, ID rules, merging, versioning.
- Edge types `contains`, `renders` and `includes`.
- Graph data layer: `Node`, `Edge`, `Evidence` value objects, `NodeType` / `EdgeType` / `Confidence` enums, and `Graph`, which merges duplicate nodes and edges as they are added.
- `Output\JsonWriter`: deterministic, pretty-printed `graph.json` (sorted by id), verified against the example in the schema doc.
- `shop` fixture app (`tests/Fixtures/apps/shop`) with `EXPECTED.md`, the hand-written ground truth (44 nodes, 58 edges, plus what must not be emitted) that extractors are scored against; ADR 0004.
- `pint.json` excluding `tests/Fixtures`, and fixtures excluded from the classmap.

### Changed
- Namespace is now `AbdullahDheir\Mapit`.
- Supported versions: PHP 8.3+, Laravel 11–13.

### Removed
- PHPStan / Larastan tooling, config, baseline and CI workflow.
- Skeleton config file, migration stub, model factory, facade, views and example command (not needed by a zero-config, static-only tool).
