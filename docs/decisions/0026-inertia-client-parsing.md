# 0026. Inertia client files: a PHP scanner, no Node

- Status: Accepted
- Date: 2026-12-09
- Builds on: [ADR 0025](0025-inertia-page-identity.md), [ADR 0012](0012-blade-extractor.md)

## Context

The links, forms and router calls of an Inertia page live in `.vue`, `.jsx`, `.tsx` and
`.svelte` files. Two ways to read them:

- **(a) A PHP scanner.** Split a single-file component into its blocks; read the script with a
  small JavaScript lexer and the template with a small markup scanner.
- **(b) A Node bridge.** When `node` runs and the app's own `node_modules` hold a parser
  (`@vue/compiler-sfc`, `svelte/compiler`, `typescript`), parse with it and fall back to (a).

Mapit must stay zero-config and must never need Node.

## Decision

Ship **(a) only**, for Vue now and React and Svelte in the PRs that follow. Each page records
how it was read in `meta.scan` (`php`); a Node path would add `node:<parser>` there.

- `Inertia\Scan\JsLexer` knows strings, template literals (a `${}` is a hole, `{}`), comments and
  regular expressions. `ScriptScanner` matches `router.<verb>(`, `Inertia.<verb>(`,
  `$inertia.<verb>(` and `<form>.<verb>(` for a `useForm()` form, and gives each call the function
  it is in, so `@click="remove"` follows to `remove()`.
- A URL is `literal`, `pattern` (a string with holes: `/orders/{}`) or `dynamic` (an expression,
  kept as text). Only a literal gets a certain edge. A pattern gets an `inferred` edge when
  exactly one route of the method fits it (`Inertia\RoutePattern`), none when zero or several do.
  A dynamic URL gives an element and no edge.
- `v-if` / `v-show` on the element or an ancestor is `meta.visible_if`. When it reads a prop that
  `share()` sets to `can('ability', Model::class)` and the model has a policy, the element also has
  an `authorized_by` edge, `inferred` because the condition is a JavaScript expression.

## Measurement

The part of (b) that could beat (a) is the template: HTML tokenising is where a hand-written
scanner is weakest. I counted candidate elements (`<Link>`, `<inertia-link>`, `<Form>`,
`<form @submit>`, `<button @click>`) per file with `@vue/compiler-sfc` and with `MarkupScanner`:

| App | `.vue` files | Same counts per file | Links | Forms | Buttons |
|---|--:|--:|--:|--:|--:|
| `inertia-vue` fixture | 7 | 7 | 7 / 7 | 3 / 3 | 7 / 7 |
| A real app (aggregate) | 67 | 67 | 108 / 108 | 21 / 21 | 117 / 117 |

Node first, PHP second. The script side could not be compared: `typescript` was not installed in
that app, which is the point: a Node path would be absent on many machines and would differ
between them. Precision and recall on the fixture are in [accuracy.md](../accuracy.md).

### React

`JsxScanner` does not lex JSX: it looks for a `<` that does not follow a name (so `Array<string>`
is a type, not a tag), reads each tag's attributes with balanced braces (strings and template
literals inside them included) and pairs open and close tags. The script is still read by
`ScriptScanner`, so `const { post } = useForm()` followed by `post('/orders')` and
`router.visit()` in a handler work the same as in Vue. Text with an apostrophe (`Don't`)
cannot hide a call: the lexer ends a string at the end of its line.

The Node comparison was not repeated: no React app and no `typescript` were at hand, so React is
measured on its fixture and unit tests only (known issue I18).

### Svelte

The markup is the file without its `<script>` and `<style>` blocks (kept as blank lines, so
line numbers hold) and goes through the same `MarkupScanner` as Vue, which now reads an attribute
that opens with `{` to its balanced `}`. `{#if}` blocks are found in the text and replayed up to
each element for its conditions. Svelte 4 (`on:submit|preventDefault`, `export let`, the `$form`
store) and Svelte 5 (`onsubmit`, `$props()`) are both in the fixture. Like React, it is measured on
its fixture and unit tests only (known issue I21).

## Consequences

- Same output on every machine, no process to spawn, nothing to time out. Nothing new to test on
  three operating systems.
- The scanner will not understand what a parser would: a spread of props onto a `<Link>`,
  `<component :is>`, handlers passed through `v-bind="$attrs"`. Those elements are skipped, not
  guessed (known issues I11 to I13).
- Reconsider for JSX and Svelte 5 runes if the scanner's results fall behind there; the
  `meta.scan` field is already where the answer would go.
