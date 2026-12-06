# `routing` fixture — expected route layer (ground truth)

Covers what `shop` does not: `match`/`any`, `'Controller@method'` strings (an `inferred`
namespace), `Route::controller`, nested `prefix`/`name` groups, array-form `Route::group`,
`apiResource ->except()`, nested resources, `withoutMiddleware`, middleware parameters,
`domain`, a `base_path()` route file, an inherited controller method, `apiPrefix`, and a
dynamic URI that must be skipped. Only `RouteExtractor` output is listed.

Hand-reviewed against the route files. Paths are relative to this folder.

## Nodes

### `route`

| id | name | defined at |
|---|---|---|
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/ping` | — | `routes/web.php:10` |
| `route:GET:/about` | — | `routes/web.php:11` |
| `route:GET:/admin/inherited` | — | `routes/web.php:23` |
| `route:GET:/admin/nested/deep` | admin.nested.deep | `routes/web.php:25` |
| `route:GET:/admin/users` | admin.users.index | `routes/web.php:22` |
| `route:GET:/admin/users/{user}` | admin.users.show | `routes/web.php:22` |
| `route:GET:/login` | login | `routes/auth.php:6` |
| `route:GET:/reports` | reports.index | `routes/web.php:12` |
| `route:GET:/users/{user}/comments` | users.comments.index | `routes/web.php:29` |
| `route:GET:/users/{user}/comments/{comment}` | users.comments.show | `routes/web.php:29` |
| `route:GET:/v1/status` | api.status | `routes/api.php:6` |
| `route:GET:{account}.example.com/dashboard` | — | `routes/web.php:32` |
| `route:GET\|POST:/contact` | contact | `routes/web.php:9` |
| `route:PATCH\|PUT:/admin/users/{user}` | admin.users.update | `routes/web.php:22` |
| `route:POST:/admin/users` | admin.users.store | `routes/web.php:22` |
| `route:POST:/submit` | submit | `routes/web.php:18` |

### `controller_action`

| id | defined at |
|---|---|
| `controller_action:App\Http\Controllers\Admin\CommentController@index` | `app/Http/Controllers/Admin/CommentController.php:7` |
| `controller_action:App\Http\Controllers\Admin\CommentController@show` | `app/Http/Controllers/Admin/CommentController.php:9` |
| `controller_action:App\Http\Controllers\Admin\UserController@index` | `app/Http/Controllers/Admin/UserController.php:7` |
| `controller_action:App\Http\Controllers\Admin\UserController@show` | `app/Http/Controllers/Admin/UserController.php:9` |
| `controller_action:App\Http\Controllers\Admin\UserController@store` | `app/Http/Controllers/Admin/UserController.php:11` |
| `controller_action:App\Http\Controllers\Admin\UserController@update` | `app/Http/Controllers/Admin/UserController.php:13` |
| `controller_action:App\Http\Controllers\PageController@about` | `app/Http/Controllers/PageController.php:7` |
| `controller_action:App\Http\Controllers\PageController@contact` | `app/Http/Controllers/PageController.php:9` |
| `controller_action:App\Http\Controllers\PageController@submit` | `app/Http/Controllers/PageController.php:11` |
| `controller_action:App\Http\Controllers\ReportController@index` | `app/Http/Controllers/ReportController.php:7` |
| `controller_action:App\Http\Controllers\ReportController@inherited` | `app/Http/Controllers/BaseController.php:7` |
| `controller_action:closure@routes/web.php:10` | `routes/web.php:10` |

### `middleware`

| id | evidence |
|---|---|
| `middleware:auth` | `routes/web.php:14` |
| `middleware:can` | `routes/web.php:24` |
| `middleware:group:api` | `bootstrap/app.php:8` |
| `middleware:group:web` | `bootstrap/app.php:7` |
| `middleware:guest` | `routes/web.php:35` |
| `middleware:throttle` | `routes/web.php:14` |

## Edges

### `handled_by`

| from | to | confidence | evidence |
|---|---|---|---|
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/ping` | `controller_action:closure@routes/web.php:10` | certain | `routes/web.php:10` |
| `route:GET:/about` | `controller_action:App\Http\Controllers\PageController@about` | inferred | `routes/web.php:11` |
| `route:GET:/admin/inherited` | `controller_action:App\Http\Controllers\ReportController@inherited` | certain | `routes/web.php:23` |
| `route:GET:/admin/nested/deep` | `controller_action:App\Http\Controllers\PageController@about` | certain | `routes/web.php:25` |
| `route:GET:/admin/users/{user}` | `controller_action:App\Http\Controllers\Admin\UserController@show` | certain | `routes/web.php:22` |
| `route:GET:/admin/users` | `controller_action:App\Http\Controllers\Admin\UserController@index` | certain | `routes/web.php:22` |
| `route:GET:/login` | `controller_action:App\Http\Controllers\PageController@about` | certain | `routes/auth.php:6` |
| `route:GET:/reports` | `controller_action:App\Http\Controllers\ReportController@index` | certain | `routes/web.php:12` |
| `route:GET:/users/{user}/comments/{comment}` | `controller_action:App\Http\Controllers\Admin\CommentController@show` | certain | `routes/web.php:29` |
| `route:GET:/users/{user}/comments` | `controller_action:App\Http\Controllers\Admin\CommentController@index` | certain | `routes/web.php:29` |
| `route:GET:/v1/status` | `controller_action:App\Http\Controllers\PageController@about` | certain | `routes/api.php:6` |
| `route:GET:{account}.example.com/dashboard` | `controller_action:App\Http\Controllers\PageController@about` | certain | `routes/web.php:32` |
| `route:GET\|POST:/contact` | `controller_action:App\Http\Controllers\PageController@contact` | certain | `routes/web.php:9` |
| `route:PATCH\|PUT:/admin/users/{user}` | `controller_action:App\Http\Controllers\Admin\UserController@update` | certain | `routes/web.php:22` |
| `route:POST:/admin/users` | `controller_action:App\Http\Controllers\Admin\UserController@store` | certain | `routes/web.php:22` |
| `route:POST:/submit` | `controller_action:App\Http\Controllers\PageController@submit` | certain | `routes/web.php:18` |

### `protected_by`

| from | to | position | evidence |
|---|---|---|---|
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/ping` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/about` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/admin/inherited` | `middleware:auth` | 1 | `routes/web.php:21` |
| `route:GET:/admin/inherited` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/admin/nested/deep` | `middleware:can` | 1 | `routes/web.php:24` |
| `route:GET:/admin/nested/deep` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/admin/users/{user}` | `middleware:auth` | 1 | `routes/web.php:21` |
| `route:GET:/admin/users/{user}` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/admin/users` | `middleware:auth` | 1 | `routes/web.php:21` |
| `route:GET:/admin/users` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/login` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/login` | `middleware:guest` | 1 | `routes/web.php:35` |
| `route:GET:/reports` | `middleware:auth` | 1 | `routes/web.php:14` |
| `route:GET:/reports` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/reports` | `middleware:throttle` | 2 | `routes/web.php:14` |
| `route:GET:/users/{user}/comments/{comment}` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/users/{user}/comments` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/v1/status` | `middleware:group:api` | 0 | `bootstrap/app.php:8` |
| `route:GET:{account}.example.com/dashboard` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET\|POST:/contact` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:PATCH\|PUT:/admin/users/{user}` | `middleware:auth` | 1 | `routes/web.php:21` |
| `route:PATCH\|PUT:/admin/users/{user}` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:POST:/admin/users` | `middleware:auth` | 1 | `routes/web.php:21` |
| `route:POST:/admin/users` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:POST:/submit` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |

## Must NOT be emitted

- No route for `Route::get('/dynamic/'.$slug, ...)`: the URI is not static.
- No `HEAD` in any id.
- No `DELETE /admin/users/{user}`: `->except(['destroy'])`.
- No `auth` edge on `/admin/nested/deep`: `withoutMiddleware('auth')`.
