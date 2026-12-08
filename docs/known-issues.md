# Known issues

Gaps found by running `mapit:scan` on real apps. None of them crashes the scan or
produces a wrong edge; each one means a link is missing or less precise than it could
be. They are deferred to P12 (real-app hardening) or v0.2 (new features).

Source: smoke test on lnk-paper (Laravel 13, 110 routes, 170 files), 2026-12-07.
Route coverage matched `route:list` exactly (110 routes + 1 dangling name).

## Controllers and services

| # | Issue | Example (lnk-paper) | Target |
|---|---|---|---|
| C1 | Inline validation is not a node: `$request->validate([...])` and `Validator::make(...)` give no `validated_by` edge and no field list. | `ArticleController@store`, `ProfileController@update`, `NewsletterController@subscribe` | v0.2 |
| C2 | Calls on the authenticated user are untyped: `auth()->user()->x()`, `$request->user()->update()` give no edge, even when `x` is a model write. | `ProfileController@update` (writes `User`), `AuthorController@follow` | P12 |
| C3 | Relation queries are not followed: `$user->notifications()->delete()`, `->update()` give no `writes` / `reads` (already noted in ADR 0007). | `NotificationController@deleteAll`, `@markAllAsRead`, `@index` | P12 |
| C4 | Service nodes are per class, not per method. A controller that calls `ArticleService::create` shows every edge the service has from any followed method, so `POST /articles` appears to reach `ArticleLiked` (dispatched only in `like()`). The edge meta (`method`) and evidence lines are correct; the viewer needs to filter by method. | `ArticleController@store` → `ArticleService` → `ArticleLiked` | P12 (viewer) |
| C5 | A route to a method the controller does not declare gives a `controller_action` node with no file and no warning. Useful as a dead-route finding. | `AuthorController@followers`, `@following`, `CommentController@like`, `DashboardController@collaboration`, `@earnings`, `@postAnalytics` | P12 |
| C6 | Package controllers (Fortify, Passkeys, Sanctum) are nodes with no body analysis, and the app's own Fortify actions (`app/Actions/Fortify/*`) are not linked to their routes (they are bound through `Fortify::createUsersUsing(...)`). | `POST /auth/register` → `RegisteredUserController@store` stops there | v0.2 |
| C8 | String and wildcard events (`Event::listen('order.*', …)`) and `Event::subscribe()` give no `listens` edge. | — | v0.2 |
| C9 | A scheduled command's `handle()` is not analysed, and a mailable's view is not linked. | — | v0.2 |

## Migrations and models

| # | Issue | Example (lnk-paper) | Target |
|---|---|---|---|
| M1 | Table names built from variables or config are skipped (no node, no warning). | `create_permission_tables` (`$tableNames['roles']`, Spatie), `create_agent_conversations_table` (`$conversationsTable`) | P12 (warn), v0.2 (Spatie config) |
| M2 | `morphs()` / `nullableMorphs()` give columns but no `references` edge (the target depends on the row). | `likes.likeable`, `seos.seoable`, `notifications.notifiable` | v0.2 (`inferred` edges from `morphMany` / `morphTo` on models) |

## UI layer

| # | Issue | Example (lnk-paper) | Target |
|---|---|---|---|
| U2 | Livewire is not linked: `wire:click` / `wire:submit` are elements with no edge to the component method, and `<livewire:…>` / `@livewire` do not include the component view. | `ui_element:…:livewire:POST:save` | Livewire adapter |
| U5 | A query-only link (`?sort=top`) points at the current page but gets no edge. | `public.tags.show` | P12 |
| U6 | A form with no `action` that JavaScript submits has no edge. | `admin.invite`, `comments-drawer`, `settings.notifications` | v0.2 |
| U3 | A literal path with a filled-in parameter does not match its route: `/posts/1` stays an unresolved placeholder instead of linking to `/posts/{post}`. | `<a href="/posts/1">` | P12 |
| U4 | Components registered with `Blade::component()`, or living outside `App\View\Components`, are not followed. | — | P12 |

## Permissions

| # | Issue | Example | Target |
|---|---|---|---|
| P1 | `Gate::define` abilities, `#[UsePolicy]` and `guessPolicyNamesUsing()` are not read. | `Gate::define('admin', …)` | v0.2 |
| P2 | `$user->hasRole()` and other checks written in PHP or `@if` give no rule, so "View as" does not dim what they hide. | `@if(auth()->user()->hasRole('admin'))` | v0.2 |
| P3 | Middleware aliases registered by a package provider have no class; `role` is then only `inferred`. | — | v0.2 |
| P4 | Roles set with `RoleMiddleware::using()`, in controller `middleware()` methods in static scans, or removed with `withoutMiddleware()` from inside a group are not followed. | — | P12 |

## Viewer and output

| # | Issue | Example (lnk-paper) | Target |
|---|---|---|---|
| V1 | `index.html` contains the app's absolute path, for the "open in editor" links (ADR 0013). A future "shareable report" mode must strip it, and review source snippets and other app details, before a file is meant to leave the machine. | any `index.html` | v0.2 (shareable report) |

## True findings in the scanned app (not Mapit bugs)

- Views link to `route('categories.create')`, `route('tag.archive')` and the literal
  path `/login`, which no route defines (found by `BladeExtractor`; 4 unresolved
  references in total with the one below).
- `ArticleController@destroy` redirects to `route('articles.index')`, which no route
  defines. Mapit lists it in `metadata.unresolved` as a `placeholder` with an `inferred`
  edge.
- `POST comments/{comment}/like` is named `like` (no `comments.` prefix), and the routes
  in C5 point to methods that do not exist.

## Fixed after the tototl run (for the record)

- The scan died at PHP's default 128 MB on an app with 471 files in `app/`: each
  extractor cached every AST it parsed. The cache is now one per scan and bounded.

## Fixed during the smoke test (for the record)

- Injected invokable actions called as `$action(...)` had no `calls` edge, so
  `CategoryController@store` / `@update` stopped before `CreateNewCategory` →
  `Category` → `categories`.
- `App\Models\Notification extends DatabaseNotification` was not a model, so the
  `notifications` table had no model and `NotificationController` had no `writes`.
