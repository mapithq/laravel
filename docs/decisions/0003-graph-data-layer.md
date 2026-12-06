# 0003. Graph data layer

- Status: Accepted
- Date: 2026-12-06
- Builds on: [ADR 0002](0002-graph-schema.md)

## Context

ADR 0002 fixed the shape of the graph. Extractors are independent and run on
cached per-file input, so something has to combine their output, and the result
has to be byte-stable between scans.

## Decision

1. **Immutable values, one mutable collector.** `Node`, `Edge` and `Evidence` are
   `final readonly` and validate the schema invariants in their constructors.
   `Graph` is the only mutable class; it merges on add.
2. **The edge key is the schema edge id**, not just `from+to+type`. The id already
   carries the method pair (`#from_method>method`), so two calls between the same
   classes through different methods remain two edges, as ADR 0002 requires.
3. **Class-keyed ids are matched case-insensitively** by lower-casing them for the
   lookup key only. The defining node's casing is what gets stored and written.
4. **Edge ids are derived, never stored.** They cannot disagree with `from`, `to`,
   `type` and `meta`.
5. **Type mismatches are impossible by construction.** The id prefix must equal
   the node type, so schema merge rule 1 ("same id, different type") cannot occur
   and needs no runtime check.
6. **Lists in `meta` merge as scalars.** Merging two `middleware` lists
   element-wise would invent an order nobody wrote. Only associative arrays recurse.
7. **Merging is commutative.** Winners are chosen by definition, then extractor
   precedence, then a deterministic content tie-break, so the order extractors
   run in cannot change the output.
8. **`JsonWriter` writes atomically** (temp file, then `rename`) and is checked
   against the example in `docs/graph-schema.md`.

## Alternatives considered

- **Key edges by `from+to+type` only** (the first draft of the task). Collapses
  `create` and `cancel` calls and loses the method-aware trace. Rejected.
- **A mutable `Node` with `merge()`.** Shorter, but a merge that changes an object
  other code still holds is a bug source. Rejected.
- **Store the edge id.** Two sources of truth. Rejected.

## Consequences

- Extractors only ever call `addNode()` / `addEdge()`.
- An invalid node or edge fails at construction, in the extractor that built it,
  not later in the writer.
- An empty list and an empty map are the same PHP value. `JsonWriter` writes empty
  `meta` and the `*_by_type` stats as `{}`; an empty nested `meta` value is a `[]`.
- Unresolved `route:?:name` ids are untouched here; the Resolver rewrites them
  and re-adds the edges.
