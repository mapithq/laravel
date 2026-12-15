# 0032. Doctor: problems found in the graph

Status: accepted

## Context

The graph already holds what is needed to spot common mistakes: a link to a route name that does
not exist, a route nothing links to, a model with no migration. Users asked for one command that
lists them and can fail a CI job, and for the same list in the viewer.

## Decision

- `Doctor\Doctor` runs after the resolver, inside `Scanner`, and stores its result in
  `metadata.problems`. The viewer and `mapit:doctor` read the same list, so they never disagree.
  Checks read the graph; they never add or change nodes or edges.
- One check class per problem `code`. Each problem has `severity`, `message`, `fix`, and `file`,
  `line` and `node` when known.
- Severities. **High** is for what certainly breaks at run time and cannot be a false positive in
  practice: a link, form or button whose literal `route('name')` names no route (the page throws
  when it renders). **Medium** is likely broken or unsafe, but a static reading can be wrong:
  a form without a CSRF token (a script may add it), a route without the access middleware that
  all its controller's other routes have, a missing view or route name used outside a link, a
  model with no migration. **Low** is worth a look: routes nothing in the app leads to, public
  controller methods no route calls, tables no model uses, run-time route names.
- `mapit:doctor` exits 1 when any problem is high, whatever `--severity` lists, and 2 for an
  invalid option. It writes nothing; `mapit:scan` stays the command that writes files.
- Heuristics are narrow on purpose, to keep noise down:
  - Orphaned routes skip API routes (`/api`, `routes/api.php`, the `api` group), the home page and
    package routes; a redirect counts as leading to a route, and so does a panel or resource that
    registers the page the route renders (Filament navigation).
  - Missing auth compares routes of one controller class, and only when exactly one of them is open,
    at least two others are protected and none uses `guest`. Sign-in flows (login, register,
    password reset, verification, OAuth callbacks, webhooks) are skipped by URI or name.
    Controllers that mix public and private routes are not reported.
  - Unrouted actions read `app/Http/Controllers` (the graph has routed actions only); a class with
    no routed method is one problem, not one per method.
  - Models without migrations are skipped when the app has no migrations at all.
  - Tables without models skip framework and common package tables, and pivots (a relation's
    `pivot_table`, the `belongsToMany` naming rule, or two or more foreign keys).
  - A route name that a link uses is reported once, as `broken_link`, not again as `unresolved`.
- Blade forms record a missing token as `meta.csrf: false`: no `@csrf`, no `_token` input and no
  `csrf_field()` / `csrf_token()` between `<form>` and `</form>`. Inertia forms are not checked:
  Inertia sends the token itself.

## Consequences

- `graph.json` gains `metadata.problems`; `ui_element` may gain `meta.csrf`. Schema stays v1:
  both are additions consumers may ignore.
- Every check is static, so the messages say "possibly" where that is true, and fixes say when
  to leave the code as it is.
- New checks are a class and a line in `Doctor`'s list.
- On a real app the first draft reported 61 problems; after the panel and sign-in rules, 51, all low
  (48 routes nothing in the code leads to, mostly called from Vue code Mapit does not read yet,
  one table, two run-time route names). Orphaned routes are therefore the noisiest check, and why it
  is low severity.
