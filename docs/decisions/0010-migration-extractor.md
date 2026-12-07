# 0010. Migration extractor

Status: accepted

## Context

Tables and columns are known only from migrations, and Mapit never connects to a
database. Foreign keys had no edge in schema v1, and `relates_to` means an Eloquent
relation, which a foreign key is not.

## Decision

- Replay the `up()` of every migration in **filename** order (as the migrator does,
  whatever folder it is in) and emit only the final state: created, altered, renamed
  and dropped tables and columns.
- A table's `file`/`line` is its last `Schema::create`. One only altered or referenced
  has none.
- New edge type `references` (table → table), one per foreign key, id ending in
  `#<column>`. Keys are also listed in the table's `meta.foreign_keys`. Additive, so
  `schema_version` stays 1. `relates_to` stays model → model.
- `constrained()` without a table follows Laravel's naming rule (`via: convention`).
- A non-literal column name sets `columns_partial`; a non-literal default is `?`; a
  non-literal table name skips the call.

## Consequences

- Raw SQL, `DB::statement`, schema dumps (`database/schema/`) and package migrations
  are not read.
- Both branches of a conditional migration are applied.
- `foreignIdFor(...)->constrained()` takes the table name from the column, not from the
  model's `$table`.
