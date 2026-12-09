# 0031. Pages and their parts in the viewer

Status: accepted

## Context

A `page` node is any view or component: a real screen (`Account/Billing`), a layout (`AppShell`) or a
small component (`FieldError`). The tree listed all of them under Pages, so a reader could not
find the screens, and the graph around a page pulled in every other page that shares its layout.

## Decision

- A page is a **part** when its `meta.kind` is `layout` or `component` (Inertia), or when other
  pages include it (`includes`) and no controller or route renders it (`renders`). This reads
  existing edges and meta, so it holds for Blade partials and any Inertia client.
- The tree lists Pages first, then **Layouts & components**, closed. Parts stay reachable, and routes
  reached only through a part are not reported as unreached.
- A part included by three or more pages is **shared**. In the graph it is shown, with a
  `shared by N pages` badge, but not opened around another node. Select it to see its pages.
- With a page, element, route or action selected, the graph note says Trace follows one path.

## Consequences

- Only the viewer changes. `graph.json` is the same.
- On tototl, Pages go from 87 to 50, the other 37 are layouts and components, and the graph around
  Account/Billing no longer fills with unrelated pages.
- The rule is a heuristic: a view that is both rendered and included counts as a page.
