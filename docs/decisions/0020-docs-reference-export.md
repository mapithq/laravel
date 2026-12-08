# 0020. The package exports its reference data for the docs site

- Status: Accepted
- Date: 2026-12-08

## Context

The docs site lives in its own repository (`mapit-docs`), apart from the package.
Hand-written lists of node types, edge types and command options drift from the code.

## Decision

- `composer docs:reference` writes `docs/reference/*.json` from the enums,
  `Graph::SCHEMA_VERSION` and the `mapit:scan` signature. It boots no app.
- The files are committed. CI fails when they are stale, so every tag carries
  data that matches its code.
- The docs build reads them from the latest release tag. No submodule.
- Publishing a release calls the `VERCEL_DEPLOY_HOOK` secret to rebuild the site.

## Consequences

- A change to an enum or the signature needs `composer docs:reference` in the same
  commit.
- `docs/reference/` is a public format for the site: renaming a key there needs a
  matching change in `mapit-docs`.
