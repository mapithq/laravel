# 0011. Resolver and scanner

## Status

Accepted.

## Context

Extractors are independent, so some of them only know a name: a route name, a view
name, a class name. Something has to link those after all of them ran, and something
has to run them.

## Decision

- The resolver builds a new `Graph` instead of mutating one. `Graph` keeps no removal
  API, and re-adding re-keyed nodes and edges reuses the normal merge rules.
- A route placeholder is rewritten only on exactly one match. A match by route name
  makes the edge `certain` (the name is written in code) and sets
  `meta.resolved_by: name`. A match by URI keeps the edge's confidence.
- No match, or several, keeps the placeholder as `inferred` and logs it.
- An edge with a missing endpoint is removed, because the schema requires both ends,
  and logged as `dangling_edge` so an extractor bug stays visible.
- Until BladeExtractor exists, the resolver gives a referenced page its view file.
- `--open` is removed until there is a viewer to open.
- Accuracy is a committed snapshot (`docs/accuracy.md`) that a test compares with a
  fresh scan, so a change in precision or recall shows up in review.

## Consequences

- `--output` can point anywhere. It is the user's explicit choice; the default stays
  inside `storage/mapit/`.
- Changing an extractor can fail the accuracy test until the report is regenerated.
