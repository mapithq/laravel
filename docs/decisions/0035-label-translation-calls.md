# 0035. Translation calls in labels are parsed, not matched

Status: accepted

## Context

ADR 0029 shows the text of a translation key as the label of an element. `Blade\LabelResolver` found the key with a regex that
knew only `__('k')`, `trans('k')` and `@lang('k')` with nothing after the key. Everything else fell through:

- `@lang('k', [...])` was stripped as a directive, the text came out empty, and the label became the element's `name`
  attribute (`btn-approve`). That is a wrong label, not a missing one.
- An escaped quote (`__('It\'s done')`), `{!! __('k') !!}`, `Lang::get`, `@choice` and `trans_choice` kept the raw call or became
  "text built in code".
- Only dotted keys were looked up, so `__('Save')` with `lang/en.json` showed "Save".
- `trans_choice` showed the raw plural string, and `{{ $a ? __('x') : __('y') }}` was "text built in code".

## Decision

- `LabelResolver` scans each `{{ }}`, `{!! !!}`, `@lang(...)` and `@choice(...)` in an element's text (minding quotes, so a `}}`
  inside a string is fine) and parses the code with php-parser. A translation call is `__`, `trans`, `trans_choice`,
  `Lang::get`, `Lang::choice`, `@lang` or `@choice` with a string literal as the first argument. Nothing else is read as one:
  a variable or built key, another function (`translate('k')`), a call wrapped in `e()`.
- When the whole visible text is one call (icons, tags, comments and whitespace aside), the label is the key as written and the
  element gets `meta.label_call`, plus `label_params` (the names of the replacements, never their values), `label_plural` and
  `label_count` for a plural call. A ternary of two non-plural calls gets both keys, `label_variants` and `label_keys`. Text
  around a call keeps the key in the text, as before; anything else keeps the code as written.
- `Resolve\LabelTranslator` looks up the key of such an element, whatever its shape, **where Laravel looks**
  (`Translations::findInLaravel()`): the app's `lang/` (or `resources/lang/`) files, a JSON key flat and a PHP key under its own
  group (`orders.approve`, never `approve`), then the framework's own `en` files (`auth`, `pagination`, `passwords`,
  `validation`) from `vendor/` when it is installed, which the app's lines override. A client's locale JSON under `resources/js`
  is not read for a Blade call: Laravel does not read it, so `__('Save')` is not "Speichern" because a Vue file says so. With text: the label is the text and
  `meta.label_key` the key. Without: the label stays the key, and `meta.label_key_missing: true` is set when the key looks like a
  dotted key, which Laravel would print as it is. A sentence with no JSON entry is its own text and is not flagged: flagging every
  `__('Plain text')` of an app with no JSON files would bury the real gaps.
- A plural line is chosen by `Support\PluralForm`, which follows Laravel's `MessageSelector` (conditions first, then the rule of the
  locale). The locale is matched exactly as written, as Laravel does: `en_US` and `pt_BR` are listed, `en-US` and `es_419` are not,
  and a locale the table does not list gets index 0, the first form. With a literal count, `:count` is filled in; without one the
  last form is shown and `:count` stays. The locale is the one of the file the text came from (the app default, then `en`, then
  any other locale, as ADR 0029 chooses once per scan).
- `{{ }}` escapes, so the label shows the translation as written, entities included (Laravel prints them as they are). `{!! !!}`,
  `@lang` and `@choice` print the translation's HTML, so for those the label shows its text: tags removed, entities decoded
  (`meta.label_html: true`). `@{{ }}`, `@{!! !!}` and `@@lang(...)` are Blade's escapes and are not calls: the label is the text Blade prints (`@lang('k')`, `{{ x }}`, `{!! x !!}`: the first `@` is dropped) and carries `meta.label_literal: true`, which `LabelTranslator` leaves alone.
- The labels of Vue and React elements (Inertia) are not changed: they still go through the pattern in `LabelTranslator`.

## Consequences

- Graph change: new `ui_element` meta keys, all additive and absent when they do not apply (`graph-schema.md`).
  `schema_version` stays 1. Node and edge ids do not change; labels change only where the old label was wrong or untranslated.
- `LabelResolver` finds the end of an echo by reading on to the closing `}}`; an opener that is never closed reads to the end of the
  element's text, so many unclosed `{{` in one long text cost about the square of its length. Element texts are short and an
  unclosed `{{` is not valid Blade, so no limit is set.
- A scan of a real app changes few labels (the ones with JSON keys, a ternary, or a directive with parameters) and flags the
  dotted keys that have no text, which it could not tell before.
- Not done: an explicit locale (`trans('k', [], 'fr')`, `Lang::get('k', [], 'fr')`: the label shows the scan's locale), a count that
  is a countable or an expression (`trans_choice('k', $items)`, `trans_choice('k', 2 + 1)`: only an integer literal counts), several calls in one label, a call in text, an app helper that only wraps `__()`, and the `:placeholder` values.
