# `controllers` fixture: expected controller layer (ground truth)

Hand-written from the source. Covers what `shop` does not: constructor and property
injection, static / `new` / container calls, an interface dependency, the depth limit
and a cycle, instance writes, an injected invokable called as `$archiver(...)`, an unknown model method, policies registered with
`Gate::policy`, an action whose name ends in `Policy`, a private helper, a closure route and the dynamic code that must be
skipped. Only `ControllerExtractor` output is listed. Edge ids are complete
(schema section 7).

## Nodes

### `service`

| id | defined at |
|---|---|
| `service:App\Actions\Fees\ActivateFeePolicy` | `app/Actions/Fees/ActivateFeePolicy.php:7` |
| `service:App\Services\Alpha` | `app/Services/Alpha.php:5` |
| `service:App\Services\Archiver` | `app/Services/Archiver.php:5` |
| `service:App\Services\Beta` | `app/Services/Beta.php:5` |
| `service:App\Services\Delta` | `app/Services/Delta.php:7` |
| `service:App\Services\Gamma` | `app/Services/Gamma.php:5` |
| `service:App\Services\Gateway` | `app/Services/Gateway.php:5` |
| `service:App\Services\Ping` | `app/Services/Ping.php:5` |
| `service:App\Services\Publisher` | `app/Services/Publisher.php:8` |
| `service:App\Services\Slugger` | `app/Services/Slugger.php:5` |

## Edges

### `validated_by`

| id | confidence | evidence |
|---|---|---|
| `controller_action:App\Http\Controllers\PostController@store\|validated_by\|form_request:App\Http\Requests\PostRequest` | certain | `app/Http/Controllers/PostController.php:38` |
| `controller_action:App\Http\Controllers\PostController@update\|validated_by\|form_request:App\Http\Requests\PostRequest` | certain | `app/Http/Controllers/PostController.php:49` |

### `reads`

| id | confidence | evidence |
|---|---|---|
| `controller_action:App\Http\Controllers\PostController@index\|reads\|model:App\Models\Post#index>popular` | certain | `app/Http/Controllers/PostController.php:30` |
| `controller_action:App\Http\Controllers\PostController@index\|reads\|model:App\Models\Post#index>mystery` | inferred | `app/Http/Controllers/PostController.php:31` |

### `writes`

| id | confidence | evidence |
|---|---|---|
| `controller_action:App\Http\Controllers\PostController@store\|writes\|model:App\Models\Post#store>save` | certain | `app/Http/Controllers/PostController.php:41` |
| `controller_action:App\Http\Controllers\PostController@update\|writes\|model:App\Models\Post#update>update` | certain | `app/Http/Controllers/PostController.php:52` |
| `controller_action:App\Http\Controllers\PostController@destroy\|writes\|model:App\Models\Post#destroy>delete` | certain | `app/Http/Controllers/PostController.php:63` |
| `service:App\Services\Publisher\|writes\|model:App\Models\Post#publish>update` | certain | `app/Services/Publisher.php:14` |

### `calls`

| id | confidence | evidence |
|---|---|---|
| `controller_action:App\Http\Controllers\PostController@index\|calls\|service:App\Services\Alpha#index>run` | certain | `app/Http/Controllers/PostController.php:32` |
| `controller_action:App\Http\Controllers\PostController@archive\|calls\|service:App\Services\Archiver#archive>__invoke` | certain | `app/Http/Controllers/PostController.php:85` |
| `controller_action:App\Http\Controllers\PostController@store\|calls\|service:App\Services\Slugger#store>make` | certain | `app/Http/Controllers/PostController.php:42` |
| `controller_action:App\Http\Controllers\PostController@store\|calls\|service:App\Services\Publisher#store>publish` | certain | `app/Http/Controllers/PostController.php:43` |
| `controller_action:App\Http\Controllers\PostController@update\|calls\|service:App\Services\Ping#update>send` | certain | `app/Http/Controllers/PostController.php:54` |
| `controller_action:App\Http\Controllers\PostController@activate\|calls\|service:App\Actions\Fees\ActivateFeePolicy#activate>handle` | certain | `app/Http/Controllers/PostController.php:91` |
| `service:App\Actions\Fees\ActivateFeePolicy\|calls\|service:App\Services\Gateway#handle>push` | certain | `app/Actions/Fees/ActivateFeePolicy.php:13` |
| `service:App\Services\Publisher\|calls\|service:App\Services\Gateway#publish>push` | certain | `app/Services/Publisher.php:15` |
| `service:App\Services\Alpha\|calls\|service:App\Services\Beta#run>run` | certain | `app/Services/Alpha.php:9` |
| `service:App\Services\Beta\|calls\|service:App\Services\Alpha#run>run` | certain | `app/Services/Beta.php:9` |
| `service:App\Services\Beta\|calls\|service:App\Services\Gamma#run>run` | certain | `app/Services/Beta.php:10` |
| `service:App\Services\Gamma\|calls\|service:App\Services\Delta#run>run` | certain | `app/Services/Gamma.php:9` |

### `renders`

| id | confidence | evidence |
|---|---|---|
| `controller_action:App\Http\Controllers\PostController@index\|renders\|page:posts.index` | certain | `app/Http/Controllers/PostController.php:35` |

### `navigates_to`

| id | confidence | evidence |
|---|---|---|
| `controller_action:App\Http\Controllers\PostController@store\|navigates_to\|route:GET:/posts` | certain | `app/Http/Controllers/PostController.php:46` |
| `controller_action:App\Http\Controllers\PostController@update\|navigates_to\|route:?:posts.missing` | inferred | `app/Http/Controllers/PostController.php:57` |
| `controller_action:App\Http\Controllers\PostController@destroy\|navigates_to\|route:GET:/posts` | certain | `app/Http/Controllers/PostController.php:67` |

### `authorized_by`

| id | confidence | evidence |
|---|---|---|
| `controller_action:App\Http\Controllers\PostController@update\|authorized_by\|policy:App\Policies\ArticleRules` | certain | `app/Http/Controllers/PostController.php:51` |
| `controller_action:App\Http\Controllers\PostController@destroy\|authorized_by\|policy:App\Policies\ArticleRules` | certain | `app/Http/Controllers/PostController.php:62` |

### `dispatches`

| id | confidence | evidence |
|---|---|---|
| `controller_action:App\Http\Controllers\PostController@store\|dispatches\|event:App\Events\PostPublished#store>` | certain | `app/Http/Controllers/PostController.php:80` |
| `controller_action:App\Http\Controllers\PostController@destroy\|dispatches\|job:App\Jobs\ReindexJob#destroy>handle` | certain | `app/Http/Controllers/PostController.php:64` |
| `controller_action:App\Http\Controllers\PostController@destroy\|dispatches\|event:App\Events\PostPublished#destroy>` | certain | `app/Http/Controllers/PostController.php:65` |
| `controller_action:closure@routes/web.php:11\|dispatches\|event:App\Events\PostPublished` | certain | `routes/web.php:12` |

### `requests_external`

| id | confidence | evidence |
|---|---|---|
| `service:App\Services\Publisher\|requests_external\|external_api:service:cms#publish>` | inferred | `app/Services/Publisher.php:16` |
| `service:App\Services\Publisher\|requests_external\|external_api:search.example.com#publish>` | certain | `app/Services/Publisher.php:17` |
| `service:App\Services\Publisher\|requests_external\|external_api:cdn.example.com#publish>` | certain | `app/Services/Publisher.php:18` |

## Must NOT be emitted

- No `service` for `App\Access\ReportRules`: it is registered with `Gate::policy`. A name ending in `Policy` alone (`ActivateFeePolicy`) does not make a policy.
- Nothing from `Delta::run` (`Post::truncate`): it is four services deep.
- Nothing from `$this->untyped->run()`, `$thing->save()`, `redirect()->route($name)` or `view('posts.'.$name)`.
- No `writes` for `$post->comments()->create()` (a relation, ModelExtractor's job).
- No `requests_external` for `Http::get($post->url)`.
