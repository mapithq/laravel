# `label-calls` fixture: expected button labels (ground truth)

Hand-written from `resources/views/orders/show.blade.php`, after a full label pass (`BladeExtractor`,
then `LabelTranslator`) with the files under `lang/`. One button per line. The shop is invented.

| line | label | `label_key` | `label_call` | other meta |
|---|---|---|---|---|
| 3 | Approve for :name | `orders.approve_for` | `@lang` | `label_params: [name]` |
| 4 | Done! | `It's done` | `__` | |
| 5 | Say hello | `Say "hi"` | `__` | |
| 6 | Approve order | `orders.approve` | `__` | |
| 7 | Approve order | `orders.approve` | `Lang::get` | |
| 8 | 3 items | `orders.items` | `@choice` | `label_plural`, `label_count: 3` |
| 9 | 1 item | `orders.items` | `trans_choice` | `label_plural`, `label_count: 1` |
| 10 | :count items | `orders.items` | `trans_choice` | `label_plural` (the count is not a literal) |
| 11 | Save changes | `Save` | `__` | |
| 12 | `orders.nothing` | | `__` | `label_key_missing` |
| 13 | Plain words | | `__` | (a sentence is its own text: not missing) |
| 14 | Approve order / Add note | `Approve order / Add note` keys: `orders.approve / orders.add_note` | `__` | `label_variants` |
| 15 | `element (text built in code) · show.blade.php:15` | | | `label_expr` |
| 16 | Approve order | `orders.approve` | `__` | `data-loading-text` HTML is not in the label |
| 17 | Add note | `orders.add_note` | `__` | icon and attribute HTML are not in the label |
| 21 | Cancel | `orders.cancel` | `__` | from `title`, the button has no text |
| 22 | `Delete orders.cancel` | | | text around a call: the key is not translated |
| 23 | Hello, :name | `orders.greet` | `__` | `label_params: [name, other]` |
| 24 | Cancel | `orders.cancel` | `trans` | a Blade comment around it is ignored |

Two links after the form, with markup inside their attributes:

| line | label | `label_key` | `label_call` | other meta |
|---|---|---|---|---|
| 30 | Approve order | `orders.approve` | `__` | `data-loading-text` and `data-x` HTML is not in the label |
| 31 | Add note | `orders.add_note` | `@lang` | `label_params: [id]`; the `title` HTML is not used (the link has text) |

Keys Laravel does not read, and HTML in a translation. `resources/js/locales/en/common.json` is a client
file: its `Close` is not used by `__('Close')`, and an unprefixed group key (`approve` for `orders.approve`) is not a key.
`{{ }}` escapes, so it prints the translation as it is; `{!! !!}` and `@lang` print its HTML, and the label shows its text.

| line | label | `label_key` | `label_call` | other meta |
|---|---|---|---|---|
| 32 | Close | | `__` | (a client JSON file is not a Laravel source) |
| 33 | approve | | `__` | (a group key needs its group) |
| 34 | Save & close | `orders.html` | `__` | `label_html` |
| 35 | `Save <b>&amp;</b> close` | `orders.html` | `__` | (escaped echo: shown as written) |
| 36 | Save & close | `orders.html` | `@lang` | `label_html` |

Escapes. Blade prints `@@lang('k')` as `@lang('k')` and `@{!! x !!}` as `{!! x !!}`: the label is that text and is not read as a call.

| line | label | `label_call` | other meta |
|---|---|---|---|
| 37 | `@lang('orders.approve')` | | `label_literal` |
| 38 | `{!! __('orders.approve') !!}` | | `label_literal` |
