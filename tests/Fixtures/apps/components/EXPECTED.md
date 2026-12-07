# `components` fixture: class components (ground truth)

Hand-written. `<x-name>` resolves to `App\View\Components\Name` before any anonymous
view. An inline template is a page `component::<name>`, located in the class file.

## Nodes

### `page`

| id | defined at |
|---|---|
| `page:home` | `resources/views/home.blade.php:1` |
| `page:profile` | `resources/views/profile.blade.php:1` |
| `page:layouts.app` | `resources/views/layouts/app.blade.php:1` |
| `page:widgets.compact` | `resources/views/widgets/compact.blade.php:1` |
| `page:widgets.full` | `resources/views/widgets/full.blade.php:1` |
| `page:components.chooser` | `resources/views/components/chooser.blade.php:1` |
| `page:component::forms.search` | `app/View/Components/Forms/Search.php:13` |
| `page:component::card` | `app/View/Components/Card.php:13` |

### `ui_element`

| id | defined at |
|---|---|
| `ui_element:layouts.app:link:GET:dashboard` | `resources/views/layouts/app.blade.php:2` |
| `ui_element:component::forms.search:button:GET:search` | `app/View/Components/Forms/Search.php:14` |
| `ui_element:component::card:link:GET:cards` | `app/View/Components/Card.php:13` |

## Edges

### `includes`

| from | to |
|---|---|
| `page:home` | `page:layouts.app` |
| `page:profile` | `page:layouts.app` |
| `page:home` | `page:component::forms.search` |
| `page:home` | `page:component::card` |
| `page:home` | `page:widgets.compact` |
| `page:home` | `page:widgets.full` |

## Must NOT be emitted

- No edge for `<x-chooser>`: its view name is dynamic, and the class hides `components/chooser.blade.php`.
