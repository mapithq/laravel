# 0012. Blade extractor

## Status

Accepted.

## Context

The map has to start at what a person clicks. Compiling or rendering views would
execute user code, which static analysis only (ADR 0001) rules out, and compiled
output loses the source line numbers evidence needs.

## Decision

- Views are scanned as text: one tokenizer for tags and directives, with comments,
  `@verbatim`, `@php`, `<script>` and `<style>` blanked out in place so offsets and
  lines are unchanged. Directive arguments and echoes are read with php-parser.
- A form is represented by its submit buttons, or by itself when it has none.
- A link that leaves the app (`https:`, `mailto:`, `#…`, `asset()`) is not an element.
  A full URL on the app's own host and base path is a path in the app. The base URL is
  `APP_URL` from `.env` (nothing else is read from it), else the default in
  `config/app.php`, so such links depend on the machine's environment.
- A target that is not written out literally is `?` and gets no edge. The exception is
  a ternary: each route or path written in a branch gets an `inferred` edge
  (`meta.via: ternary`), which stays `inferred` after the resolver matches it.
- `@auth` / `@guest` become `protected_by` from the element to `middleware:auth`,
  so `ui_element` is now a valid source of that edge (additive, no schema bump).
- `@can('x', $post)` names no class, so the model is guessed from the variable name
  and the edge is `inferred`. A gate ability without a subject has no edge.
- Elements stay with the view that writes them. A page reaches a partial's elements
  through `includes` then `contains`; no copied `contains` edges.
- `<x-name>` resolves as Laravel does: the class `App\View\Components\Name` first,
  else the anonymous view `components.<name>`. For a class, `render()` is read, never
  run: a literal `view()` / `View::make()` / `$this->view()` name, or an inline
  template (`Blade::render()`, heredoc or string), which becomes the page
  `component::<name>` located in the class file. Several results are all linked as
  `inferred`; a computed one gives no edge. The edge cites the tag and the `render()`
  line, so a layout's elements reach every page that uses it.
- Livewire actions are recorded on the element; linking them is a later adapter.

## Consequences

- Not seen: elements built in PHP or JavaScript, components registered with
  `Blade::component()` or outside `App\View\Components`, component
  `href`s composed inside the component, Alpine handlers, buttons tied to a form with
  `form="id"`.
- A literal URI matches a route only when it equals the route URI (`/posts/1` does
  not match `/posts/{post}`).
