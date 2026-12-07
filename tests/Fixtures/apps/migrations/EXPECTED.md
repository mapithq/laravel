# `migrations` fixture: expected table layer (ground truth)

Hand-written. Covers what `shop` does not: later `Schema::table` changes (add, change,
rename, drop), a migration in a subfolder (filename order wins), table rename and drop,
every foreign key style, a non-literal column name, a table never created by the app
and a named connection. Only `MigrationExtractor` output is listed. `drafts` is dropped
and `authors` is renamed to `writers`, so neither is a node.

## Nodes

### `table`

`publishers` and `teams` are only referenced; `users` is altered but never created.

| id | defined at |
|---|---|
| `table:books` | `database/migrations/2026_01_02_000000_create_books_table.php:11` |
| `table:publishers` | — |
| `table:reporting.stats` | `database/migrations/2026_01_04_000000_reshape_tables.php:22` |
| `table:teams` | — |
| `table:users` | — |
| `table:writers` | `database/migrations/2026_01_01_000000_create_authors_table.php:11` |

## Edges

### `references`

| id | on delete |
|---|---|
| `table:books\|references\|table:publishers#publisher_id` | `restrict` |
| `table:books\|references\|table:writers#author_id` | `cascade` |
| `table:books\|references\|table:writers#editor_id` | `set null` |
| `table:users\|references\|table:teams#team_id` | — |
