# `routing` fixture: expected route layer (ground truth)

Covers what `shop` does not: `match`/`any`, `'Controller@method'` strings (an `inferred`
namespace), `Route::controller`, nested `prefix`/`name` groups, array-form `Route::group`,
`apiResource ->except()`, nested resources, `withoutMiddleware`, middleware parameters,
`domain`, a `base_path()` route file, an inherited controller method, `apiPrefix`,
`Route::view`, `Route::redirect` / `permanentRedirect`, `Route::singleton ->creatable()`,
`Route::apiResources` with options, and a dynamic URI that must be skipped. Only
`RouteExtractor` output is listed.

**Written by hand** from `routes/web.php`, `routes/api.php`, `routes/auth.php` and
`bootstrap/app.php`, applying Laravel's routing rules, without looking at extractor
output. Paths are relative to this folder.

Rules used:

- `web` routes get the `web` group (`bootstrap/app.php:7`), `api` routes the `api` group
  (`bootstrap/app.php:8`) and the `v1` prefix (`apiPrefix: 'v1'`). Group middleware is position 0.
- Middleware keeps application order; `withoutMiddleware('auth')` removes `auth`.
- A route is *named* only when its chain (or a resource/singleton) names it: a bare group
  prefix such as `admin.` is not a name.
- `Route::any` and `Route::redirect` register every verb: id `DELETE|GET|OPTIONS|PATCH|POST|PUT`
  (`HEAD` dropped because `GET` is present). `Route::view` is `GET` only.
- A route defined by a multi-line call is defined on the line of the registering call.
- `Route::view` has no controller: `renders` a `page:<view>` reference (no file, BladeExtractor defines it).
- `Route::redirect` has `navigates_to` the route that serves the destination path; a full URL has
  none; a path no route serves points at an unresolved placeholder `route:?:<path>`
  (`inferred`).
- An inherited controller method is defined in the parent class file.

Unless a row says otherwise, `confidence` is `certain`. Exceptions: `route:GET:/about` ->
`PageController@about` (`'PageController@about'` assumes `App\Http\Controllers`), and the
`/legacy` redirect (unresolved target).

## Nodes

### `route`

| id | name | defined at |
|---|---|---|
| `route:GET\|POST:/contact` | contact | `routes/web.php:12` |
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/ping` | — | `routes/web.php:13` |
| `route:GET:/about` | — | `routes/web.php:14` |
| `route:GET:/reports` | reports.index | `routes/web.php:15` |
| `route:POST:/submit` | submit | `routes/web.php:21` |
| `route:GET:/admin/users` | admin.users.index | `routes/web.php:25` |
| `route:POST:/admin/users` | admin.users.store | `routes/web.php:25` |
| `route:GET:/admin/users/{user}` | admin.users.show | `routes/web.php:25` |
| `route:PATCH\|PUT:/admin/users/{user}` | admin.users.update | `routes/web.php:25` |
| `route:GET:/admin/inherited` | — | `routes/web.php:26` |
| `route:GET:/admin/nested/deep` | admin.nested.deep | `routes/web.php:28` |
| `route:GET:/users/{user}/comments` | users.comments.index | `routes/web.php:32` |
| `route:GET:/users/{user}/comments/{comment}` | users.comments.show | `routes/web.php:32` |
| `route:GET:{account}.example.com/dashboard` | — | `routes/web.php:35` |
| `route:GET:/login` | login | `routes/auth.php:6` |
| `route:GET:/welcome` | welcome | `routes/web.php:40` |
| `route:GET:/docs/start` | — | `routes/web.php:41` |
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/home` | — | `routes/web.php:42` |
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/old-contact` | — | `routes/web.php:43` |
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/go-away` | — | `routes/web.php:44` |
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/legacy` | — | `routes/web.php:45` |
| `route:GET:/profile` | profile.show | `routes/web.php:47` |
| `route:GET:/profile/create` | profile.create | `routes/web.php:47` |
| `route:POST:/profile` | profile.store | `routes/web.php:47` |
| `route:GET:/profile/edit` | profile.edit | `routes/web.php:47` |
| `route:PATCH\|PUT:/profile` | profile.update | `routes/web.php:47` |
| `route:DELETE:/profile` | profile.destroy | `routes/web.php:47` |
| `route:GET:/posts` | posts.index | `routes/web.php:48` |
| `route:GET:/posts/{post}` | posts.show | `routes/web.php:48` |
| `route:GET:/tags` | tags.index | `routes/web.php:48` |
| `route:GET:/tags/{tag}` | tags.show | `routes/web.php:48` |
| `route:GET:/v1/status` | api.status | `routes/api.php:6` |
| `route:?:/not-registered` | placeholder, unresolved | — |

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
| `controller_action:App\Http\Controllers\PostController@index` | `app/Http/Controllers/PostController.php:7` |
| `controller_action:App\Http\Controllers\PostController@show` | `app/Http/Controllers/PostController.php:9` |
| `controller_action:App\Http\Controllers\ProfileController@create` | `app/Http/Controllers/ProfileController.php:9` |
| `controller_action:App\Http\Controllers\ProfileController@destroy` | `app/Http/Controllers/ProfileController.php:17` |
| `controller_action:App\Http\Controllers\ProfileController@edit` | `app/Http/Controllers/ProfileController.php:13` |
| `controller_action:App\Http\Controllers\ProfileController@show` | `app/Http/Controllers/ProfileController.php:7` |
| `controller_action:App\Http\Controllers\ProfileController@store` | `app/Http/Controllers/ProfileController.php:11` |
| `controller_action:App\Http\Controllers\ProfileController@update` | `app/Http/Controllers/ProfileController.php:15` |
| `controller_action:App\Http\Controllers\ReportController@index` | `app/Http/Controllers/ReportController.php:7` |
| `controller_action:App\Http\Controllers\ReportController@inherited` | `app/Http/Controllers/BaseController.php:7` |
| `controller_action:App\Http\Controllers\TagController@index` | `app/Http/Controllers/TagController.php:7` |
| `controller_action:App\Http\Controllers\TagController@show` | `app/Http/Controllers/TagController.php:9` |
| `controller_action:closure@routes/web.php:13` | `routes/web.php:13` |

### `middleware`

| id | evidence |
|---|---|
| `middleware:auth` | `routes/web.php:17, routes/web.php:24` |
| `middleware:can` | `routes/web.php:27` |
| `middleware:group:api` | `bootstrap/app.php:8` |
| `middleware:group:web` | `bootstrap/app.php:7` |
| `middleware:guest` | `routes/web.php:38` |
| `middleware:throttle` | `routes/web.php:17` |

### `page`

| id | defined at |
|---|---|
| `page:docs.start` | — |
| `page:welcome` | — |

## Edges

### `handled_by`

| from | to | confidence | evidence |
|---|---|---|---|
| `route:GET\|POST:/contact` | `controller_action:App\Http\Controllers\PageController@contact` | certain | `routes/web.php:12` |
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/ping` | `controller_action:closure@routes/web.php:13` | certain | `routes/web.php:13` |
| `route:GET:/about` | `controller_action:App\Http\Controllers\PageController@about` | inferred | `routes/web.php:14` |
| `route:GET:/reports` | `controller_action:App\Http\Controllers\ReportController@index` | certain | `routes/web.php:15` |
| `route:POST:/submit` | `controller_action:App\Http\Controllers\PageController@submit` | certain | `routes/web.php:21` |
| `route:GET:/admin/users` | `controller_action:App\Http\Controllers\Admin\UserController@index` | certain | `routes/web.php:25` |
| `route:POST:/admin/users` | `controller_action:App\Http\Controllers\Admin\UserController@store` | certain | `routes/web.php:25` |
| `route:GET:/admin/users/{user}` | `controller_action:App\Http\Controllers\Admin\UserController@show` | certain | `routes/web.php:25` |
| `route:PATCH\|PUT:/admin/users/{user}` | `controller_action:App\Http\Controllers\Admin\UserController@update` | certain | `routes/web.php:25` |
| `route:GET:/admin/inherited` | `controller_action:App\Http\Controllers\ReportController@inherited` | certain | `routes/web.php:26` |
| `route:GET:/admin/nested/deep` | `controller_action:App\Http\Controllers\PageController@about` | certain | `routes/web.php:28` |
| `route:GET:/users/{user}/comments` | `controller_action:App\Http\Controllers\Admin\CommentController@index` | certain | `routes/web.php:32` |
| `route:GET:/users/{user}/comments/{comment}` | `controller_action:App\Http\Controllers\Admin\CommentController@show` | certain | `routes/web.php:32` |
| `route:GET:{account}.example.com/dashboard` | `controller_action:App\Http\Controllers\PageController@about` | certain | `routes/web.php:35` |
| `route:GET:/login` | `controller_action:App\Http\Controllers\PageController@about` | certain | `routes/auth.php:6` |
| `route:GET:/profile` | `controller_action:App\Http\Controllers\ProfileController@show` | certain | `routes/web.php:47` |
| `route:GET:/profile/create` | `controller_action:App\Http\Controllers\ProfileController@create` | certain | `routes/web.php:47` |
| `route:POST:/profile` | `controller_action:App\Http\Controllers\ProfileController@store` | certain | `routes/web.php:47` |
| `route:GET:/profile/edit` | `controller_action:App\Http\Controllers\ProfileController@edit` | certain | `routes/web.php:47` |
| `route:PATCH\|PUT:/profile` | `controller_action:App\Http\Controllers\ProfileController@update` | certain | `routes/web.php:47` |
| `route:DELETE:/profile` | `controller_action:App\Http\Controllers\ProfileController@destroy` | certain | `routes/web.php:47` |
| `route:GET:/posts` | `controller_action:App\Http\Controllers\PostController@index` | certain | `routes/web.php:48` |
| `route:GET:/posts/{post}` | `controller_action:App\Http\Controllers\PostController@show` | certain | `routes/web.php:48` |
| `route:GET:/tags` | `controller_action:App\Http\Controllers\TagController@index` | certain | `routes/web.php:48` |
| `route:GET:/tags/{tag}` | `controller_action:App\Http\Controllers\TagController@show` | certain | `routes/web.php:48` |
| `route:GET:/v1/status` | `controller_action:App\Http\Controllers\PageController@about` | certain | `routes/api.php:6` |

### `protected_by`

| from | to | position | evidence |
|---|---|---|---|
| `route:GET\|POST:/contact` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/ping` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/about` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/reports` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/reports` | `middleware:auth` | 1 | `routes/web.php:17` |
| `route:GET:/reports` | `middleware:throttle` | 2 | `routes/web.php:17` |
| `route:POST:/submit` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/admin/users` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/admin/users` | `middleware:auth` | 1 | `routes/web.php:24` |
| `route:POST:/admin/users` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:POST:/admin/users` | `middleware:auth` | 1 | `routes/web.php:24` |
| `route:GET:/admin/users/{user}` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/admin/users/{user}` | `middleware:auth` | 1 | `routes/web.php:24` |
| `route:PATCH\|PUT:/admin/users/{user}` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:PATCH\|PUT:/admin/users/{user}` | `middleware:auth` | 1 | `routes/web.php:24` |
| `route:GET:/admin/inherited` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/admin/inherited` | `middleware:auth` | 1 | `routes/web.php:24` |
| `route:GET:/admin/nested/deep` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/admin/nested/deep` | `middleware:can` | 1 | `routes/web.php:27` |
| `route:GET:/users/{user}/comments` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/users/{user}/comments/{comment}` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:{account}.example.com/dashboard` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/login` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/login` | `middleware:guest` | 1 | `routes/web.php:38` |
| `route:GET:/welcome` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/docs/start` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/home` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/old-contact` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/go-away` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/legacy` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/profile` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/profile/create` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:POST:/profile` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/profile/edit` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:PATCH\|PUT:/profile` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:DELETE:/profile` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/posts` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/posts/{post}` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/tags` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/tags/{tag}` | `middleware:group:web` | 0 | `bootstrap/app.php:7` |
| `route:GET:/v1/status` | `middleware:group:api` | 0 | `bootstrap/app.php:8` |

### `renders`

| from | to | confidence | evidence |
|---|---|---|---|
| `route:GET:/welcome` | `page:welcome` | certain | `routes/web.php:40` |
| `route:GET:/docs/start` | `page:docs.start` | certain | `routes/web.php:41` |

### `navigates_to`

| from | to | confidence | evidence |
|---|---|---|---|
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/home` | `route:GET:/about` | certain | `routes/web.php:42` |
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/old-contact` | `route:GET\|POST:/contact` | certain | `routes/web.php:43` |
| `route:DELETE\|GET\|OPTIONS\|PATCH\|POST\|PUT:/legacy` | `route:?:/not-registered` | inferred | `routes/web.php:45` |

## Must NOT be emitted

- No route for `Route::get('/dynamic/'.$slug, ...)`: the URI is not static.
- No `HEAD` in any id.
- No `DELETE /admin/users/{user}`: `->except(['destroy'])`.
- No `create` / `edit` routes for `users` (apiResource), and no `store` / `update` / `destroy`
  for `posts`, `tags` or `users.comments` (`only`).
- No `auth` edge on `/admin/nested/deep`: `withoutMiddleware('auth')`.
- No `controller_action` and no `handled_by` for the `Route::view` and `Route::redirect` routes.
- No `navigates_to` for `/go-away`: its destination is an external URL.
- No `meta.name` of `admin.` on `/admin/inherited`: a bare group prefix is not a name.
