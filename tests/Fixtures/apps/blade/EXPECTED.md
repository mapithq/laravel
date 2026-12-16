# `blade` fixture: expected UI layer (ground truth)

Hand-written from the views. Only `BladeExtractor` output is listed; there are no routes, so every
target is a `route:?:` placeholder.

`orders/files.blade.php` holds links to files in `public/` (ADR 0041). The extractor keeps the element and a
`navigates_to` edge with `meta.asset`, `meta.target_kind: asset`; the Resolver drops the edge unless a route has the URI.

## Nodes

### `page`

| id | defined at |
|---|---|
| `page:layouts.main` | `resources/views/layouts/main.blade.php:1` |
| `page:posts` | `resources/views/posts.blade.php:1` |
| `page:partials.user-menu` | `resources/views/partials/user-menu.blade.php:1` |
| `page:partials.draft` | `resources/views/partials/draft.blade.php:1` |
| `page:partials.row` | `resources/views/partials/row.blade.php:1` |
| `page:components.forms.input` | `resources/views/components/forms/input.blade.php:1` |
| `page:components.nav-link` | `resources/views/components/nav-link.blade.php:1` |
| `page:components.primary-button` | `resources/views/components/primary-button.blade.php:1` |
| `page:orders.files` | `resources/views/orders/files.blade.php:1` |
| `page:mail::message` | — |

### `ui_element`

| id | label | defined at |
|---|---|---|
| `ui_element:layouts.main:link:GET:home` | Home | `resources/views/layouts/main.blade.php:2` |
| `ui_element:layouts.main:link:GET:/about` | About | `resources/views/layouts/main.blade.php:3` |
| `ui_element:layouts.main:link:GET:/contact` | Contact us | `resources/views/layouts/main.blade.php:4` |
| `ui_element:layouts.main:link:GET:App\Http\Controllers\HelpController@index` | Help | `resources/views/layouts/main.blade.php:5` |
| `ui_element:layouts.main:link:GET:?` | Dynamic | `resources/views/layouts/main.blade.php:6` |
| `ui_element:layouts.main:link:GET:?~2` | Dynamic route | `resources/views/layouts/main.blade.php:7` |
| `ui_element:layouts.main:link:GET:dashboard` | Dashboard | `resources/views/layouts/main.blade.php:17` |
| `ui_element:layouts.main:link:GET:login` | Log in | `resources/views/layouts/main.blade.php:19` |
| `ui_element:layouts.main:link:GET:register` | Register | `resources/views/layouts/main.blade.php:22` |
| `ui_element:partials.user-menu:link:GET:profile` | Profile | `resources/views/partials/user-menu.blade.php:1` |
| `ui_element:posts:link:GET:posts.show` | Read | `resources/views/posts.blade.php:5` |
| `ui_element:posts:link:GET:posts.show~2` | More | `resources/views/posts.blade.php:6` |
| `ui_element:posts:button:DELETE:posts.destroy` | Delete | `resources/views/posts.blade.php:11` |
| `ui_element:posts:link:GET:upgrade` | Upgrade | `resources/views/posts.blade.php:17` |
| `ui_element:posts:link:GET:posts.manage` | Manage | `resources/views/posts.blade.php:21` |
| `ui_element:posts:link:GET:reports` | Reports | `resources/views/posts.blade.php:25` |
| `ui_element:posts:button:PUT:/posts/1` | Save | `resources/views/posts.blade.php:30` |
| `ui_element:posts:button:JS:?` | Cancel | `resources/views/posts.blade.php:31` |
| `ui_element:posts:form:GET:search` | Search posts | `resources/views/posts.blade.php:34` |
| `ui_element:posts:button:POST:subscribe` | Subscribe | `resources/views/posts.blade.php:39` |
| `ui_element:posts:livewire:POST:save` | Store | `resources/views/posts.blade.php:42` |
| `ui_element:posts:livewire:POST:like` | Like | `resources/views/posts.blade.php:45` |
| `ui_element:orders.files:link:GET:/images/logo.png` | Logo | `resources/views/orders/files.blade.php:1` |
| `ui_element:orders.files:link:GET:/files/terms.pdf` | Terms | `resources/views/orders/files.blade.php:2` |
| `ui_element:orders.files:link:GET:/storage/invoices/1.pdf` | Invoice | `resources/views/orders/files.blade.php:3` |
| `ui_element:orders.files:link:GET:/sitemap.xml` | Sitemap | `resources/views/orders/files.blade.php:4` |
| `ui_element:orders.files:link:GET:/feed.json` | Feed | `resources/views/orders/files.blade.php:5` |
| `ui_element:orders.files:link:GET:/downloads/price-list` | Price list | `resources/views/orders/files.blade.php:6` |
| `ui_element:orders.files:link:GET:/orders/1/invoice.pdf` | Invoice PDF | `resources/views/orders/files.blade.php:7` |

## Edges

### `navigates_to`

| from | to |
|---|---|
| `ui_element:layouts.main:link:GET:home` | `route:?:home` |
| `ui_element:layouts.main:link:GET:/about` | `route:?:/about` |
| `ui_element:layouts.main:link:GET:/contact` | `route:?:/contact` |
| `ui_element:layouts.main:link:GET:App\Http\Controllers\HelpController@index` | `route:?:action:App\Http\Controllers\HelpController@index` |
| `ui_element:layouts.main:link:GET:dashboard` | `route:?:dashboard` |
| `ui_element:layouts.main:link:GET:login` | `route:?:login` |
| `ui_element:layouts.main:link:GET:register` | `route:?:register` |
| `ui_element:partials.user-menu:link:GET:profile` | `route:?:profile` |
| `ui_element:posts:link:GET:posts.show` | `route:?:posts.show` |
| `ui_element:posts:link:GET:posts.show~2` | `route:?:posts.show` |
| `ui_element:posts:link:GET:upgrade` | `route:?:upgrade` |
| `ui_element:posts:link:GET:posts.manage` | `route:?:posts.manage` |
| `ui_element:posts:link:GET:reports` | `route:?:reports` |
| `ui_element:orders.files:link:GET:/images/logo.png` | `route:?:/images/logo.png` |
| `ui_element:orders.files:link:GET:/files/terms.pdf` | `route:?:/files/terms.pdf` |
| `ui_element:orders.files:link:GET:/storage/invoices/1.pdf` | `route:?:/storage/invoices/1.pdf` |
| `ui_element:orders.files:link:GET:/sitemap.xml` | `route:?:/sitemap.xml` |
| `ui_element:orders.files:link:GET:/feed.json` | `route:?:/feed.json` |
| `ui_element:orders.files:link:GET:/downloads/price-list` | `route:?:/downloads/price-list` |
| `ui_element:orders.files:link:GET:/orders/1/invoice.pdf` | `route:?:/orders/1/invoice.pdf` |

### `submits_to`

| from | to |
|---|---|
| `ui_element:posts:button:DELETE:posts.destroy` | `route:?:DELETE:posts.destroy` |
| `ui_element:posts:button:PUT:/posts/1` | `route:?:PUT:/posts/1` |
| `ui_element:posts:form:GET:search` | `route:?:search` |
| `ui_element:posts:button:POST:subscribe` | `route:?:subscribe` |

### `contains`

| from | to |
|---|---|
| `page:layouts.main` | `ui_element:layouts.main:link:GET:home` |
| `page:layouts.main` | `ui_element:layouts.main:link:GET:/about` |
| `page:layouts.main` | `ui_element:layouts.main:link:GET:/contact` |
| `page:layouts.main` | `ui_element:layouts.main:link:GET:App\Http\Controllers\HelpController@index` |
| `page:layouts.main` | `ui_element:layouts.main:link:GET:?` |
| `page:layouts.main` | `ui_element:layouts.main:link:GET:?~2` |
| `page:layouts.main` | `ui_element:layouts.main:link:GET:dashboard` |
| `page:layouts.main` | `ui_element:layouts.main:link:GET:login` |
| `page:layouts.main` | `ui_element:layouts.main:link:GET:register` |
| `page:partials.user-menu` | `ui_element:partials.user-menu:link:GET:profile` |
| `page:posts` | `ui_element:posts:link:GET:posts.show` |
| `page:posts` | `ui_element:posts:link:GET:posts.show~2` |
| `page:posts` | `ui_element:posts:button:DELETE:posts.destroy` |
| `page:posts` | `ui_element:posts:link:GET:upgrade` |
| `page:posts` | `ui_element:posts:link:GET:posts.manage` |
| `page:posts` | `ui_element:posts:link:GET:reports` |
| `page:posts` | `ui_element:posts:button:PUT:/posts/1` |
| `page:posts` | `ui_element:posts:button:JS:?` |
| `page:posts` | `ui_element:posts:form:GET:search` |
| `page:posts` | `ui_element:posts:button:POST:subscribe` |
| `page:posts` | `ui_element:posts:livewire:POST:save` |
| `page:posts` | `ui_element:posts:livewire:POST:like` |
| `page:orders.files` | `ui_element:orders.files:link:GET:/images/logo.png` |
| `page:orders.files` | `ui_element:orders.files:link:GET:/files/terms.pdf` |
| `page:orders.files` | `ui_element:orders.files:link:GET:/storage/invoices/1.pdf` |
| `page:orders.files` | `ui_element:orders.files:link:GET:/sitemap.xml` |
| `page:orders.files` | `ui_element:orders.files:link:GET:/feed.json` |
| `page:orders.files` | `ui_element:orders.files:link:GET:/downloads/price-list` |
| `page:orders.files` | `ui_element:orders.files:link:GET:/orders/1/invoice.pdf` |

### `includes`

| from | to |
|---|---|
| `page:layouts.main` | `page:components.nav-link` |
| `page:layouts.main` | `page:partials.user-menu` |
| `page:posts` | `page:layouts.main` |
| `page:posts` | `page:components.primary-button` |
| `page:posts` | `page:components.forms.input` |
| `page:posts` | `page:mail::message` |
| `page:posts` | `page:partials.draft` |
| `page:posts` | `page:partials.row` |

### `authorized_by`

| from | to |
|---|---|
| `ui_element:posts:button:DELETE:posts.destroy` | `policy:App\Policies\PostPolicy` |
| `ui_element:posts:link:GET:upgrade` | `policy:App\Policies\PostPolicy` |
| `ui_element:posts:link:GET:posts.manage` | `policy:App\Policies\PostPolicy` |

### `protected_by`

| from | to |
|---|---|
| `ui_element:layouts.main:link:GET:dashboard` | `middleware:auth` |
| `ui_element:layouts.main:link:GET:login` | `middleware:auth` |
| `ui_element:layouts.main:link:GET:register` | `middleware:auth` |

## Must NOT be emitted

- No element for `{{ asset('x.png') }}` (`orders/files.blade.php:8`).
- No change to an element id: a static file link keeps `link:GET:<path>`.
- Nothing from `{{-- --}}`, `<!-- -->` or `@verbatim` blocks.
- No element for the external (`https://`) or fragment (`#top`) links, or `<button type="button">` without `wire:click`.
- No `includes` for the dynamic `@include($dynamic)`, the missing `@includeIf` view or the missing `@includeFirst` candidate.
- No `authorized_by` for the gate ability `view-reports` (no model).
