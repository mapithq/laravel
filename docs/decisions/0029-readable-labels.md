# 0029. Readable labels from language files

Status: accepted

## Context

A button whose text is `{{ $t('account.invoice') }}` or `{{ __('admin.queue.inspect') }}` was labelled
with the call, or the bare key. Readers could not tell what the element says. Some labels are code
the extractors cannot evaluate (`{{ $label }}`, `a?.b format(x)`). The viewer also never said what
Trace does.

## Decision

- `Support\Translations` reads the app's language files as text: Laravel `lang/` and `resources/lang/`
  (`{locale}.json`, `{locale}/{file}.php`) and the `.json` locale files of a client under
  `resources/js` (folders `locales`, `lang`, `i18n`, `translations`). Nested keys are dotted.
  Only plain string values count. A key is looked up in the app's default locale (`config/app.php`),
  then `en`, then any other locale in name order. No project name or path is assumed.
- `Resolve\LabelTranslator` runs after the Resolver and returns a new graph (a node added under an
  existing id keeps its first label). A `ui_element` label that is one translation call (`$t`, `t`, `__`,
  `trans`, `@lang`, and the like), several calls, or a bare key found in the files shows its text; the
  key goes to `meta.label_key`. A label that is code, or a call whose key is built in code, becomes
  `<kind> (text built in code) · <file>:<line>`, with the source in `meta.label_expr`. A key with no
  text is left as it was: nothing is guessed.
- The viewer shows the key or the source as a tooltip on the label, searches by key, and says what Trace
  does (a tooltip on the button, a reason when it is off, a line above the steps).

## Consequences

- Node ids do not change; only labels and meta. Search by the old text still works through the key.
- On a real app, 119 of 187 elements show their text, 23 are named by place, none shows a raw call.
- An app that keeps its text outside these folders (a database, a remote service) shows keys as before.
