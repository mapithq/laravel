# FAQ

### Do I need to configure or annotate anything?

No. Mapit infers everything from your code and Laravel's conventions.

### Does it change my code?

No. It writes only to `storage/mapit/`, with a `.gitignore` there.

### Does it use AI? Does my code get uploaded?

No and no. See [privacy](privacy.md).

### Does it need a database or a running server?

No. It needs an app that `php artisan` can boot, so it can read the routes. If it
cannot read them from the router, it falls back to parsing `routes/*.php` and tells
you why.

### Can I run it in production?

Install it as a dev dependency (`--dev`) and run it on your machine or in CI. The
output describes your app's internals, so do not put it anywhere public.

### What do `certain` and `inferred` mean?

`certain`: the link is written in your code, such as `route('orders.store')`.
`inferred`: Mapit had to interpret it, such as an interface with two possible
implementations. When it cannot tell at all, it adds no link.

### How accurate is it?

[Accuracy](accuracy.md) reports precision and recall against the test fixtures.
Those are small apps written to test Mapit, so expect lower recall on a real one:
the [known issues](known-issues.md) list what is not read yet. Every link shows its
file and line, so you can check any of them.

### Why is a link I expect missing?

The most common reasons:

- a route name or view name built at run time;
- `wire:click` / `wire:submit`: Livewire actions are shown but not linked to the
  component method;
- `$request->validate()` inline: only FormRequest classes become nodes;
- a query on a relation or on `auth()->user()`.

### Which front ends are supported?

Blade, Inertia with Vue, React or Svelte, and Filament 3 or newer panels. Livewire
is partial. A JavaScript front end that calls your API with `fetch` or Axios,
outside Inertia, is not mapped.

### Is `mapit:doctor` safe to act on?

Treat it as a list of things to check. A route "nothing links to" may be called by
a webhook, a mobile app or JavaScript that Mapit does not read.

### Does it get faster on the second run?

No. Every run scans the whole app.

### Where do I report a wrong link?

[Open an issue](https://github.com/mapithq/mapit-laravel/issues) with the node or link id
from the viewer and the few lines of code it should have been read from.
