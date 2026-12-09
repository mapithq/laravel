# 0025. Inertia pages: identity, gate and component files

- Status: Accepted
- Date: 2026-12-09
- Builds on: [ADR 0024](0024-filament-adapter.md), [ADR 0007](0007-controller-extractor.md)

## Context

An Inertia app answers a request with a page name (`Orders/Index`), and the browser loads a
Vue, React or Svelte component for it. Mapit knew nothing of this: the controller's
`Inertia::render()` gave no edge. This ADR covers the server side only; how the component
files are read is decided in a later ADR, once that code exists.

## Decision

- **Gate.** The adapter runs when `inertiajs/inertia-laravel` is in `composer.json`
  (`Stack::hasInertiaServer`). `hasInertia` stays as it was: it also fires on `@inertiajs/*`
  alone, which says nothing about the server. The controller analyser reads `Inertia::render()`,
  `inertia()` and `Inertia::location()` only then. `Route::inertia()` is a macro that only the
  package defines, so it is read whatever the stack says.
- **Page id.** `page:inertia::<Name>`, the name as the PHP code writes it (case and `/` kept).
  `inertia` is a reserved view namespace, like `livewire`, so it never meets a Blade view
  and the Resolver's view lookup skips it. A name that is not a literal gives no page.
- **Who emits what.** `RouteExtractor` (`Route::inertia`) and `ControllerExtractor`
  (`Inertia::render`, `inertia()`) emit the page reference and the `renders` edge, the way they
  do for `Route::view` and `view()`. `InertiaExtractor` runs after them and defines the page
  at its component file. The per-call facts live on the `renders` edge (`meta.via`, `props`,
  `prop_flags`, `props_complete`); the page node carries their union.
- **Component file.** Read from the app's own page resolver in `resources/js/app.*` or
  `ssr.*`: every `` `./pages/${name}.vue` `` or `'./pages/' + name + '.vue'` is a pattern, aliases
  from `vite.config.*` and `tsconfig.json` / `jsconfig.json` included, `@` defaulting to
  `resources/js`. If no pattern finds a file, Laravel's `resources/js/Pages/` (then `pages/`) is
  tried and the page says `meta.file_via: convention`. Names are matched against the real
  file list, so `Pages` and `pages` differ on every operating system. A name with no file keeps
  its node, with `meta.missing_component` and no file: it is a dead route.
- **Page node.** Defined at the component file, line 1. `meta.client` is `vue3`, `vue2`,
  `react` or `svelte` from the extension and the packages in `package.json`.
- **Props.** Literal keys only, never values; `Inertia::defer`, `optional`, `lazy`, `always`,
  `merge`, `deepMerge` and `scroll` become `meta.prop_flags`. A variable, a spread, a computed
  key or `->with()` makes the list `props_complete: false`.
- **Shared props.** The literal keys `share()` returns in the class that extends
  `Inertia\Middleware`, as dotted paths three levels deep, go on that middleware's node
  (`meta.shared_props`), merged with the node the routes already give it. No new node type.
- **Redirects.** `Inertia::location(route('x'))` is a `navigates_to` edge to the route,
  `meta.via: Inertia::location`; a URL string is not followed.

## Consequences

- Reading `.vue`, `.jsx`, `.tsx` and `.svelte` (links, forms, router calls) is not part of this
  decision; until it lands a page has no `ui_element`.
- Everything not read is listed in `docs/known-issues.md` (I1 to I10) with a size.
- `ProjectFiles::frontend()` lists `resources/js`; it is not part of `all()`, so an app with
  no Inertia pays nothing for it.
