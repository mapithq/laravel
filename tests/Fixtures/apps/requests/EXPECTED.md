# `requests` fixture: expected form request layer (ground truth)

Hand-written from the source. Covers what `shop` does not: pipe strings, `Rule::`
objects (chained too), rule objects, closures, non-literal rules and keys, a
non-array `rules()`, and every `authorize()` outcome. Only `FormRequestExtractor`
output is listed. The abstract `BaseRequest` is not a node.

## Nodes

### `form_request`

| id | defined at |
|---|---|
| `form_request:App\Http\Requests\ArchiveOrderRequest` | `app/Http/Requests/ArchiveOrderRequest.php:7` |
| `form_request:App\Http\Requests\PingRequest` | `app/Http/Requests/PingRequest.php:7` |
| `form_request:App\Http\Requests\SearchOrderRequest` | `app/Http/Requests/SearchOrderRequest.php:5` |
| `form_request:App\Http\Requests\StoreOrderRequest` | `app/Http/Requests/StoreOrderRequest.php:10` |
| `form_request:App\Http\Requests\UpdateOrderRequest` | `app/Http/Requests/UpdateOrderRequest.php:7` |
