# 0020. The package exports its reference data for the docs site

- Status: Accepted
- Date: 2026-12-08

## Context

The docs site lives in its own repository (`mapit-docs`), apart from the package.
Hand-written lists of node types, edge types and command options drift from the code.

## Decision

- `composer docs:reference` writes `docs/reference/*.json` from the enums,
  `Graph::SCHEMA_VERSION` and the `mapit:scan` signature. It boots no app.
- The files are committed. CI fails when they are stale, so the committed data
  always matches the code.
- The docs site keeps its own copy of the generated pages, refreshed by hand from a
  checkout of this package. While this repository is private, a hosted build cannot
  read it without a token, and the site is to need no secrets or variables.

## Consequences

- A change to an enum or the signature needs `composer docs:reference` in the same
  commit.
- `docs/reference/` is a public format for the site: renaming a key there needs a
  matching change in `mapit-docs`.
- After a release, run `npm run sync` in `mapit-docs` and commit, or the site falls
  behind. If this repository becomes public, the site can fetch at build time.
