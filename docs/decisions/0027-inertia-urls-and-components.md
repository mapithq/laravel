# 0027. Inertia URLs and the component graph

Status: accepted

## Context

PRs 2 to 4 read links, forms and router calls from Vue, React and Svelte files, but an app that
builds URLs with Ziggy (`route('orders.show', id)`) or Wayfinder (`import { store } from
'@/actions/...'`) gave elements with no edge, and a link in a layout or child component was on no page.

## Decision

- **Ziggy**: a target that is exactly one `route('name', ...)` call (also `this.route`, and with a
  `+ '?query'` tail) is a `route` target. It becomes a `route:?:{name}` placeholder; the Resolver links it by name, as for Blade.
- **Wayfinder**: imports are read per file. A specifier ending in `actions/<Namespace/Controller>`
  gives the action `Class@method` (named import = method; default import plus `.method`, or
  `__invoke`); one ending in `routes[/a/b]` gives a route name `a.b.name`. `.url()`, `.get()`,
  `.form()` and so on are ignored. The element's method comes from the surrounding verb; when
  the code does not state one (`router.visit(store())`, `<Form {...store.form()}>`), the
  element is marked `meta.method_guessed` and the route's own method wins.
- **Spread forms**: `{...x.form()}` (React, Svelte) and `v-bind="x.form()"` (Vue) are read like `action`.
- **Names built by the app**: Ziggy names may carry a prefix the static route list does not
  show. A script route name that matches nothing may match the one route whose name ends with
  `.<name>`; the edge is `inferred` with `meta.resolved_by = name-suffix`. Two matches leave it unresolved.
- **Component graph**: components imported (by relative path or alias, extension probed) and
  used as a tag, and layouts named by `defineOptions({ layout })`, `export const layout`,
  `Page.layout =` or `export { default as layout }`, become `page:inertia::@/<path>` nodes
  (`meta.kind` component or layout) reached from the page by `includes` (`meta.via`). A
  component's own elements belong to it once (the Blade partial rule). Search is breadth first, capped at 400 files.

## Consequences

Components outside `resources/js` and dynamic tags (`<component :is>`) are not followed
(known-issues). The suffix match can pick the wrong one of several apps' routes only when exactly one name ends with it.
