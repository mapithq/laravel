# 0030. Say what an unresolved reference looked for

Status: accepted

## Context

`metadata.unresolved` gave an id such as `route:?:company.dashboard` and the places that used it.
The viewer printed `placeholder: route:?:company.dashboard (...)`. "Placeholder" and the `route:?:`
spelling are the resolver's own words; a reader had to guess what was missing, and that a name
built at run time (`route(\`a.${name}\`)`) can never be resolved.

## Decision

- Each `placeholder` and `missing_view` entry gains `target`: `{by, value, method?}` where `by` is
  `name`, `uri`, `action` or `view`. The Resolver fills it from the placeholder's own meta; nothing
  is guessed. `dangling_edge` keeps `missing`. No field is removed, so a reader of the old shape still works.
- The viewer writes one sentence per entry, links the first three places to the editor, and says
  when a name is built at run time. A graph without `target` falls back to the old text.

## Consequences

- `graph-schema.md` lists `target`. The schema version is unchanged: the field is optional and added.
- On tototl the two remaining entries read as run-time names, not as internal ids.
