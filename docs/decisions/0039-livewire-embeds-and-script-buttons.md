# 0039. Livewire embeds and script buttons

Status: accepted (the code follows in separate changes)

## Context

A page that embeds a Livewire component (`@livewire('order-notes')`, `<livewire:order-search />`) does not include
the component's view, so its buttons are not on the page's trace, and `wire:click` / `wire:submit` have no edge to the
component method (known issue U2). A full-page Livewire page has no link to its view. A `<button>` that a script
handles (outside a form, or `type="button"`) is not on the map at all, although it is a large share of the buttons of
a real app.

Precision over recall: when Mapit cannot tell which class it is, it adds no edge, or an `inferred` one with its
reason, and writes an unresolved entry. Everything here is additive. `schema_version` stays 1.

## Decision

### Livewire component names

A name is resolved by the first rule that applies:

| Source | Result |
|---|---|
| `@livewire(OrderNotes::class)` | that class, `certain`, `meta.via: class` |
| a literal `Livewire::component('order-notes', OrderNotes::class)` in `app/` | `certain`, `via: registered` |
| dotted name to studly segments under the namespace: a literal `class_namespace` in `config/livewire.php`, else the default of the installed major (3 and later: `App\Livewire`, 2: `App\Http\Livewire`), then `<Class>\Index` (3 and later) | `certain`, `via: namespace` |
| a class found only under the other default namespace | `inferred`, `via: legacy-namespace` |
| a variable, `<livewire:dynamic-component :is>`, `<livewire:is>`, or no class found | no edge; an unresolved entry of kind `livewire` (reason `dynamic` or `no-class`) |

The installed major comes from `composer.lock`. A Filament page class stays with the Filament reader. The rules
follow the Livewire 3.6.3 source; Livewire 4 and Volt were not checked.

### Component views and edges

A component's views are the literal `view('...')` calls its `render()` returns (parents followed). With no
`render()`, the view is `livewire.<name>` under the default view path, when the file exists. With several views,
every edge is `inferred`. No new edge type:

- Embed: `page:orders.show` `includes` `page:livewire.order-notes`, `meta.directive: livewire`, `meta.component`,
  `meta.name`, `meta.via`. One edge stands for every embed of a view on a page, so `meta.name` and `meta.via` are
  written only when every use agrees.
- Full page: `page:livewire::<FQCN>` `includes` the component's view, same meta.
- Method: in a view that component C renders, `wire:click="addNote"` gives the element that exists today a `triggers`
  edge to `controller_action:<C>@addNote`. `certain` when C (or an app parent) declares a public method of that name
  and one component renders the view; `inferred` when several do. Magic actions (`$set`, `$toggle`, `$refresh`,
  `$dispatch`, `$parent.*`) get `meta.livewire.magic: true` and no edge. An undeclared method: no edge, unresolved
  reason `no-method`. The method bodies are walked like a controller action, so `writes` and `dispatches` follow.

### Script buttons

- A submit button (`type` omitted or `submit`) or a `submit` / `image` input outside any `<form>` with
  `form="approve-form"` joins the form with that `id` (compared as written) in the same view, as a normal submitter.
  Existing ids do not change:
  - A form with a submit button inside keeps those elements. Each joined button is one more `button` element, and its
    `~N` is numbered after the elements found without it, wherever it sits.
  - A form with no submit button inside stays the one `form` element. A joined button with `formaction` or `formmethod` is its own `button`
    element. The form takes the label and, as a second evidence line, the line of the first other joined button, and
    also that button's guards when it is the only one.
  - When no form in the view has that id, there is no element: the form may be in a layout or a partial, which
    Mapit does not put together with this view.

  A button inside a `<form>` stays with that form, whatever its `form=` says. HTML would send it to the named form;
  this is a known limit.
- Any other `<button>` outside a form, or `type="button"` inside one, without a `wire:` attribute or `formaction`,
  is a `ui_element` with `kind` `button` and method `JS`. Its target is the `#id` of the modal it opens
  (`data-bs-toggle="modal"` with `data-bs-target`, or `data-toggle="modal"` with `data-target`), else the element's
  own literal `#id`, else `?`: `ui_element:orders.actions:button:JS:#notesModal`, `...:JS:#print-order`,
  `...:JS:?~2`. It has `meta.handler: script`, `meta.opens` (the modal) and `meta.data` (the names of its `data-*`
  attributes, never their values). It has `contains` (and the usual guard edges), never `navigates_to` or
  `submits_to`.
- No element for: `type="reset"`; `data-bs-dismiss` / `data-dismiss` (close buttons); a button with no text, `title`
  or `aria-label`; a button whose tag holds `$attributes` (a component's button: its type and handlers come from the
  caller); a button inside an `<a>` (or an `<x-…>` tag) whose `href` goes somewhere (not empty, `#...` or `javascript:`; the link is what
  happens); and, in a view that opens a form
  with `Form::open()`, `Form::model()` or `html()->form()`, a button that is not `type="button"` (it submits that
  form, which Mapit does not read). The same holds for a button inside a form component (an `<x-…>` tag named `form`
  or `…-form`, or one with `wire:submit`).

The id is a new case of the existing rule (method `JS`). A repeat of a key still gets `~2`, `~3`.

## Consequences

- Script buttons add many elements to busy apps (about 15% more nodes on one app measured). The viewer will hide
  them behind a toggle, in a later change.
- `~N` numbers of targetless script buttons shift when a button is added above; the `#id` forms are stable.
- A `type="submit"` button in a partial that another view includes inside its `<form>` is listed as a script button:
  Mapit reads one view at a time.
- A component found only under the other default namespace is `inferred`: without a config file or a registration,
  the app would fail at run time unless it registers the component somewhere Mapit does not read.
