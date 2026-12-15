# Mapit (working name)

Zero-config Laravel package that statically analyzes a Laravel app and builds a
"living map": UI element (link/form/button) → route → controller → FormRequest →
service → model → table, plus events, jobs, policies and external calls.
Output: a graph JSON + a self-contained interactive HTML viewer (tree + graph).

## Product principles (do not violate)
1. **Zero-config**: the user runs one command. No config files, no annotations,
   no changes to their code. Everything is inferred from code and conventions.
2. **Evidence first, AI second**: every edge must carry evidence
   (file + line + extractor name). AI may only name/explain nodes or fill gaps,
   and AI-inferred edges must be marked `confidence: inferred`.
3. **Confidence on every edge**: `certain` (explicit in code) | `inferred`.
4. **Never pollute the user's repo**: write output only to `storage/mapit/`
   (Mapit writes a `.gitignore` there). Never modify user files.
5. **Incremental** (planned, not implemented): cache per file content hash; re-parse
   only changed files.
6. **Static analysis only** in v0.x — never boot HTTP, never hit the DB,
   never execute user code paths (reading `route:list --json` is allowed).

## Stack
- PHP 8.3+, Laravel 11/12/13 support; namespace `Mapit`
- `nikic/php-parser` for PHP AST
- Custom Blade scanner (regex + tokenizer) for `route()`, `url()`, `action=`,
  `href=`, `@can`, `wire:click`, `wire:submit`, `<x-...>` components, `@include`
- Viewer: single HTML file, vanilla JS + Cytoscape.js (inlined, no CDN at runtime)
- Tests: Pest + Orchestra Testbench, with fixture apps in `tests/Fixtures/apps/`

## Architecture
```
src/
  MapitServiceProvider.php
  Commands/ScanCommand.php          # php artisan mapit:scan [--json] [--open]
  Graph/                            # Node, Edge, Evidence, Confidence, Graph (pure data)
  Detect/StackDetector.php          # reads composer.json/package.json → enabled extractors
  Extractors/                       # one class per layer, implements Extractor
    RouteExtractor.php
    ControllerExtractor.php
    FormRequestExtractor.php
    ModelExtractor.php              # relations: hasMany, belongsTo, ...
    MigrationExtractor.php          # tables + columns
    BladeExtractor.php
    EventExtractor.php / JobExtractor.php / PolicyExtractor.php (phase 2)
  Resolve/Resolver.php              # links names → nodes (route name → route → action)
  Cache/FileHashCache.php           # planned, not implemented
  Output/JsonWriter.php, HtmlWriter.php
resources/viewer/                   # viewer source, built into one HTML template
tests/Fixtures/apps/                # small fake Laravel apps used as test input
docs/ARCHITECTURE.md, docs/decisions/ (ADRs), docs/graph-schema.md
```

## Node types
`page`, `ui_element`, `route`, `controller_action`, `form_request`, `service`,
`model`, `table`, `event`, `listener`, `job`, `notification`, `mailable`, `command`,
`scheduler`, `policy`, `middleware`, `external_api`, `panel`, `resource`

## Edge types
`navigates_to`, `submits_to`, `handled_by`, `validated_by`, `calls`, `reads`,
`writes`, `schedules` (scheduler → job/command), `relates_to` (model → model), `maps_to_table`,
`references` (table → table, one per foreign key), `dispatches`, `listens`, `authorized_by`,
`protected_by`, `requests_external`, `contains` (page → ui_element),
`renders` (controller_action → page), `includes` (page → page), `registers` (panel/resource →
resource/page), `manages` (resource → model), `triggers` (ui_element → controller_action)

## Workflow rules for Claude
- Work in small steps. One extractor (or one feature) per task, each with tests.
- Before coding a new extractor: write the fixture + failing Pest test first.
- Run `composer test` before saying a task is done.
- After any meaningful change: update `docs/ARCHITECTURE.md`; if a design decision
  was made, add an ADR in `docs/decisions/NNNN-title.md`; add a line to CHANGELOG.md.
- Use Conventional Commits. Explain *why* in the commit body.
- If a pattern can't be resolved statically, emit an `inferred` edge or skip it —
  never guess silently.
- Keep extractors independent and pure: input = parsed files, output = nodes/edges.

## Commands
- `composer test` — Pest
- `composer format` — Pint
- Try on a real app: in that app's composer.json add a path repository pointing
  here, `composer require --dev <vendor>/mapit:@dev`, then `php artisan mapit:scan --open`

## PHP version
- Run PHP, Composer scripts and artisan with **PHP 8.4**: the installed dependencies
  need it, even though the package supports 8.3+. Under Herd the binary is `php84`
  (`php84 vendor/bin/pest`); elsewhere, any `php` whose `php -v` reports 8.4.

## Before every pull request
1. `php84 vendor/bin/pest` and `php84 vendor/bin/pint --test` pass.
2. Scan a real Laravel app the owner approved. Keep its path outside the repo (in
   `CLAUDE.local.md`, which is gitignored). Run `mapit:scan` in static mode and write
   the output outside the app. Report counts only: errors, nodes, edges and anything
   newly unresolved. If the scan cannot run, say so; do not open the PR as if it had
   passed. Never edit the app's files.
3. Check that system commands work on macOS, Linux and Windows.

## Cross-platform commands
- Any system command the package runs or the docs tell a user to run must work on
  macOS, Linux and Windows: branch on `PHP_OS_FAMILY` where they differ, build paths
  without assuming `/`, and avoid shell-only syntax (pipes, `&&`, `sed`, `open`).
