# Contributing

## Set up

```bash
git clone https://github.com/mapithq/mapit-laravel.git
cd laravel
composer install
```

The package supports PHP 8.3+, but the development dependencies currently need
**PHP 8.4**.

## Check your change

```bash
composer test       # Pest
composer format     # Pint
```

## Rules the project does not bend

1. **Zero-config.** No config file, no annotations, no changes to the user's code.
2. **Evidence on every node and edge**: file, line, extractor name.
3. **Confidence on every edge.** `certain` only when it is explicit in the code,
   otherwise `inferred`. If you cannot tell, emit nothing. Never guess silently.
4. **Static only.** No HTTP, no database, no executing the user's code.
5. **Write only to `storage/mapit/`.**
6. **Cross-platform.** Anything the package runs must work on macOS, Linux and
   Windows.

`tests/ArchTest.php` enforces some of these.

## Pull requests

- One branch per change, named like `feat/livewire-actions` or `fix/route-alias`.
- [Conventional Commits](https://www.conventionalcommits.org/). Say *why* in the
  body.
- Add a line to `CHANGELOG.md` under "Unreleased".
- `CHANGELOG.md` is edited by hand.
- Update `docs/ARCHITECTURE.md`. If you made a design decision, add a record in
  `docs/decisions/NNNN-title.md`.
- If you changed node types, edge types or a command's options, run
  `composer docs:reference` and commit the result.

## How to add an extractor

An extractor reads one layer of an app and adds nodes and edges to the graph.
The contract is [`src/Extractors/Extractor.php`](src/Extractors/Extractor.php):

```php
interface Extractor
{
    public function supports(Stack $stack): bool;

    public function extract(ProjectFiles $files, Graph $graph): void;
}
```

Say you want to map broadcast channels from `routes/channels.php`.

### 1. Write the fixture first

Make a tiny fake app with only what your extractor needs:

```
tests/Fixtures/apps/channels/
  routes/channels.php
  app/Broadcasting/OrderChannel.php
  EXPECTED.md
```

`EXPECTED.md` is the ground truth, written by hand: every node and edge the
extractor must produce, with file and line, and what it must **not** produce.
Copy the format from `tests/Fixtures/apps/policies/EXPECTED.md`; the parser is
`tests/Support/ExpectedGraph.php`.

Include the awkward cases: a name built from a variable, an abstract class, a
file with a syntax error.

### 2. Write the failing test

```php
it('matches the expected channels', function () {
    $fixture = __DIR__.'/../../Fixtures/apps/channels';
    $graph = new Graph;
    (new ChannelExtractor)->extract(ProjectFiles::for($fixture), $graph);

    $expected = ExpectedGraph::fromFile($fixture.'/EXPECTED.md');
    $report = ExpectedGraph::diff('job', $expected->nodeIds('job'), ExpectedGraph::actualNodeIds($graph, 'job'));

    expect($report)->toBe('', "\n".$report);
});
```

(Use the node and edge types your extractor really emits.)

### 3. Implement it

`src/Extractors/JobExtractor.php` is the shortest one to copy.

- Read files only through `ProjectFiles` (`app()`, `routes()`, `views()`,
  `stmts()`). `stmts()` gives you a parsed AST with fully qualified names, shared
  with the other extractors.
- Write only through `Graph::addNode()` and `Graph::addEdge()`. The graph merges
  duplicates, so never call another extractor.
- Give every node and edge an `Evidence` naming your extractor.
- To point at something another layer owns (a route by name, for example), emit a
  placeholder and let `Resolve\Resolver` link it.
- Return `false` from `supports()` when the app does not use the package you read.
- A broken or unusual file must not stop the scan.

A new node or edge type also needs `Graph/NodeType.php` or `Graph/EdgeType.php`,
`docs/graph-schema.md`, a label and color in `resources/viewer/viewer.js`, and
`composer docs:reference`.

### 4. Register it

Add it to both lists in `src/Scanner.php` (`forApplication()` and
`staticOnly()`). When two extractors describe the same node, the winner is set in
`Graph/Precedence.php`, not by the order of the list.

### 5. Try it on a real app

In the app's `composer.json`, add a path repository pointing at your clone:

```json
"repositories": [{ "type": "path", "url": "../laravel" }]
```

```bash
composer require --dev mapithq/mapit-laravel:@dev
```

```bash
php artisan mapit:scan --open
```

Check a few of your new links against the code, and look at what is newly
unresolved.
