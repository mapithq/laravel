# 0008. Form request extractor

Status: accepted

## Context

`ControllerExtractor` only references form requests. The map also needs what each one
validates and who may send it, read without running `rules()` or `authorize()`.

## Decision

- One `form_request` node per concrete class in `app/` that descends from `FormRequest`.
  Methods inherited from an app parent count; their evidence points at the parent.
- Rules are stored as strings per field. Pipe strings are split; array elements are
  kept whole. `Rule::` chains are written as `Rule::name(args)->more(args)`, rule
  objects as `new FQCN`, closures as `closure`, anything non-literal as `?`.
- Only literal arrays in `return [...]` and `return array_merge(...)` are read. Any
  other shape, a spread or a non-literal key sets `rules_partial`.
- `authorize` is `true`, `false`, `policy` (a user `can()` or `Gate::allows|denies|check`
  with a literal ability), `default` (not declared in the app) or `unknown`. Only a
  single `return` is interpreted.
- No edge is emitted. Schema v1 has no edge starting at a `form_request`, so the policy
  check stays in meta.

## Consequences

- `$rules = [...]; return $rules;` yields no fields, only `rules_partial`.
- A negated or combined check (`! ...`, `a && b`) is `unknown`.
- Linking a request's policy check to its `policy` node needs a schema change.
