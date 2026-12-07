# 0009. Model extractor

Status: accepted

## Context

`ControllerExtractor` only references models. The map needs each model's table and
relations, read without booting Eloquent.

## Decision

- One `model` node per concrete class in `app/` (not just `app/Models`) that descends
  from `Model`, `Pivot`, `Authenticatable` or `DatabaseNotification` (table
  `notifications`, the framework parent's `$table`, unless the app sets its own). Properties and methods are looked up on
  the class, its app traits, then its app parents.
- The table is a literal `$table`, else Laravel's naming rule (pivots: singular). A
  literal `$connection` prefixes it (`content.tags`). A computed `$table` or a
  `getTable()` override gives no table and no edge.
- A relation is a `return $this-><relation>(...)`, with any fluent chain after it. A
  non-literal related class is skipped. `morphTo` has no single target: it is listed in
  `meta.morph_to`.
- A foreign key written in code is kept. Without one, `hasOne`, `hasMany` and
  `belongsTo` get Laravel's default, marked `via: convention`. Polymorphic, through and
  pivot keys are not derived.
- A `relates_to` edge id ends in `#<relation name>`. Without it, `writtenPosts` and
  `editedPosts`, both User to Post, would merge into one edge and lose a key.

## Consequences

- Relations built another way (`through()->has()`, a relation stored in a variable
  first) are missed.
- A connection named explicitly that happens to be the default still prefixes the table.
- Models whose parent class lives in a package (other than the framework's) are not
  recognised.
