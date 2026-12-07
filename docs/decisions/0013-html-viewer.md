# 0013. HTML viewer

## Status

Accepted.

## Context

The map has to be browsable by someone who ran one command, offline, from a file
on disk, without installing a frontend toolchain.

## Decision

- Plain HTML, CSS and JavaScript, inlined by PHP into a single file. No npm, no
  build step. Cytoscape.js 3.35.0 (MIT) is vendored in `resources/viewer/vendor`.
- The graph is embedded as an `application/json` script with every `<` escaped,
  so text from the scanned app cannot close the tag. The viewer writes that text
  with `textContent` only.
- The app's absolute path goes into `index.html` for "open in editor" links, and
  never into `graph.json` (schema section 2). Both live in `storage/mapit/`.
- The tree and Trace follow chains method by method (schema section 9), not raw
  edges. Narrower than section 9 in three places, to keep a chain about what it
  touches: `relates_to` is listed in the tree but not expanded and left out of
  Trace; `renders` and a controller's `navigates_to` (a redirect) are not
  expanded; `references` and `protected_by` are shown in the graph and details only.
- Hiding a node type in the tree skips over it, so what is below stays reachable.

## Consequences

- Each `index.html` carries about 440 KB of Cytoscape.
- Updating Cytoscape means replacing the vendored file by hand.
- The viewer's JavaScript has no automated tests; PHP tests cover what gets
  written, and behaviour is checked in a browser.
