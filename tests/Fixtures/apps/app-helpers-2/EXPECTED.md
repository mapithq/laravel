# `app-helpers-2` fixture: expected results (ground truth)

Hand-written. The shop is invented. `composer.json` autoloads `app/helpers.php`; see ADR 0037 (amendment: dead names).
`resources/views/panel/dead.blade.php` calls the wrappers; the routes are `panel.orders.index`, `panel.orders.show`
and `panel.orders.update`.

| function | what it is |
|---|---|
| `shopRoute` | guarded; the strip step puts a space where the prefix was (`app/helpers.php:7`) |
| `shopRouteRaw` | unguarded; the same bug (`app/helpers.php:16`) |
| `shopCleanRoute` | guarded; the strip step removes the prefix: correct |

## `dead.blade.php`

| line | call | result |
|---|---|---|
| 1 | `shopRoute('panel.orders.show')` | dynamic target, `target_reason: strip_leaves_space`, `target_name: panel. orders.show`, `target_guarded: true`; no edge. Doctor: `broken_link` medium, "so the link is empty." |
| 2 | `shopRouteRaw('panel.orders.show')` | same, unguarded. Doctor: `broken_link` high, "so the page fails to render." |
| 3-4 | `shopRouteRaw('panel.orders.update')` in a form (the element is at the button, line 4) | same, unguarded. Doctor: `broken_link` high, "submits to" |
| 6 | `shopRoute('orders.show')` | edge to `panel.orders.show`, no problem |
| 7 | `shopCleanRoute('panel.orders.show')` | edge to `panel.orders.show`, no problem |
| 8 | `shopRouteRaw('orders.index')` | edge to `panel.orders.index`, no problem |

The ids of the lines 1 to 3 end in `:?` and have no `navigates_to` / `submits_to` edge.

## `form.blade.php`

Line 1: `shopRouteRaw('panel.orders.show')` in a link, in a view whose name is `form`. Unguarded dead name: `broken_link` high, worded "points to" (the view name must not make it read as a form).
