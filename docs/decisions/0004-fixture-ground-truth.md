# 0004. Fixture apps with hand-written ground truth

- Status: Accepted
- Date: 2026-12-06
- Builds on: [ADR 0002](0002-graph-schema.md)

## Context

Extractors are about to be written one at a time. Unit tests per extractor show
that each piece works, but not how close a full scan is to the truth, and not
whether it emits things it should not. We need one fixed answer to measure
against, written before the code that will be measured.

## Decision

1. **Each fixture app ships an `EXPECTED.md`** listing every node and edge a
   perfect scan produces (schema v1 ids, confidence, key `meta`, evidence
   `file:line`), and a **"Must NOT be emitted"** list. A scan is scored by set
   comparison on ids: missing ids cost recall, extra ids cost precision.
2. **It is written by hand**, from the source, never generated from Mapit's own
   output. Generating it would only check that Mapit agrees with itself.
3. **Line numbers are part of the truth** and a test keeps them honest: every
   `file:line` must name an existing, non-blank line. Fixture files are excluded
   from Pint so formatting never moves them.
4. **The `shop` fixture is all `certain`.** Dynamic code (inferred edges,
   unresolved placeholders) goes in a separate fixture so the two kinds of
   accuracy are measured apart.
5. **A form is represented by its submit button.** The button becomes the
   `ui_element` (`ui_element:checkout:button:POST:orders.store`, as in the schema
   example), takes the form's method and action, and its evidence includes the
   `<form>` line. The `<form>` tag is not a node of its own.
6. **A link inside a loop is one element**, labelled with its raw Blade expression.

## Consequences

- Changing a fixture means updating its `EXPECTED.md` in the same commit; the
  reference test fails otherwise (for moved lines, not for wrong content).
- Decisions 5 and 6 bind the future `BladeExtractor`. Changing them means
  changing this ADR and every `EXPECTED.md`.
