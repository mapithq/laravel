# 0002. Graph schema v1

- Status: Accepted
- Date: 2026-12-06
- Details: [docs/graph-schema.md](../graph-schema.md)

## Context

Every extractor, the resolver, the JSON writer and the viewer share one graph
format. Extractors are independent and run on cached, per-file input, so the
format has to let their outputs be combined without coordination, produce stable
diffs between scans, and keep the "evidence first" rule: every claim points at a
file and line.

## Decision

1. **IDs are readable strings built from the code's own names**: `<type>:<key>`,
   such as `route:POST:/orders` or `model:App\Models\Order`. They contain no line
   numbers (the one exception is a closure action, which has no other name) and
   no absolute paths. Consumers treat them as opaque.
2. **Class-level `service` and `model` nodes. The method lives on the edge**:
   `meta.method` (called) and `meta.from_method` (caller). A trace follows only
   edges whose `from_method` matches the method it arrived through, so one
   button's chain never mixes in calls from sibling methods.
3. **Evidence on nodes as well as edges**, with the same shape
   (`file`, `line`, `extractor`, `snippet`).
4. **Three edge types added to CLAUDE.md's list**: `contains` (page → ui_element),
   `renders` (controller_action or route → page), `includes` (page → page). Without
   them pages would be disconnected from both their elements and their controllers.
5. **Merge by id, precedence-based.** The defining extractor wins `file`/`line`/`label`,
   evidence is unioned, `certain` beats `inferred`. A reference that never resolves
   becomes an `unresolved` placeholder with `inferred` confidence instead of being dropped.
6. **Extractors emit symbolic ids for names they cannot resolve** (`route:?:orders.store`);
   the resolver rewrites them.
7. **`schema_version` is an integer, separate from the package version.** Additive
   changes do not bump it. Removals, renames, meaning changes and any ID rule change do.
8. **Deterministic output**: sorted nodes, edges, evidence and keys, so diffs
   between scans show real changes only.

## Alternatives considered

- **Hash or UUID ids.** Short, but unreadable: diffs, test fixtures and bug
  reports all become harder. Rejected.
- **Line numbers in ids.** Every edit above a symbol would change its id, break
  the cache and make every diff noisy. Rejected.
- **Method-level `service` and `model` nodes** (`OrderService::create`). Precise,
  but multiplies the node count and clutters the viewer. Class-level nodes plus
  `from_method`/`method` keep the graph small and the chains exact.
- **Evidence on edges only.** Nodes with no evidence cannot be explained or
  checked, which breaks "evidence first". Rejected.
- **Silently dropping unresolved references.** Hides gaps. A visible, `inferred`
  placeholder tells the user what Mapit could not see.

## Consequences

- Extractors stay independent. Any of them may emit any node, and merging
  reconciles them.
- Tracing needs the method-aware rule. It is a little more logic in the viewer
  and the trace code, in return for correct chains.
- Class-level nodes lose detail on their own. The detail is on the edges, and a
  per-method view can be derived later without a schema change.
- Changing an ID rule is expensive: it bumps `schema_version` and invalidates
  caches. The rules are therefore fixed up front and documented per type.
- Node evidence grows with the number of references. If it becomes a problem
  we can cap it in a later, additive change.
- Open point: services are found by an extractor not yet listed in
  `docs/ARCHITECTURE.md` (the examples call it `ServiceExtractor`). It needs its
  own task before the `service` layer can be built.
