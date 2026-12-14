<?php

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Route;
use Mapit\Extractors\RouteExtractor;
use Mapit\Graph\Confidence;
use Mapit\Graph\Graph;
use Mapit\Routes\RuntimeRouteReader;
use Mapit\Routes\StaticRouteReader;
use Mapit\Support\ProjectFiles;
use Mapit\Tests\Support\ExpectedGraph;

/*
 * Routes registered by `withRouting(then:)`, `withRouting(using:)` and a `RouteServiceProvider` (ADR 0034).
 * The `route-provider` and `multi-domain` fixtures give the ground truth; small temporary apps (invented,
 * `shop`) give the mechanics.
 */

const PROVIDER_FIXTURE = __DIR__.'/../../Fixtures/apps/route-provider';

function scanFixture(string $root): Graph
{
    $graph = new Graph;
    (new RouteExtractor)->extract(ProjectFiles::for($root), $graph);

    return $graph;
}

/**
 * Writes an app into a temporary folder, scans its routes and removes it.
 *
 * @param  array<string, string>  $files  path => contents
 */
function scanTemp(array $files, ?Closure $inspect = null): Graph
{
    $root = sys_get_temp_dir().'/mapit-then-'.uniqid();
    foreach ($files as $path => $contents) {
        @mkdir(dirname("{$root}/{$path}"), 0777, true);
        file_put_contents("{$root}/{$path}", $contents);
    }

    try {
        $graph = scanFixture($root);
        $inspect?->__invoke($root);

        return $graph;
    } finally {
        (new Filesystem)->deleteDirectory($root);
    }
}

/** @return list<string> route ids, sorted, placeholders left out */
function routeIdsOf(Graph $graph): array
{
    $ids = array_values(array_filter(ExpectedGraph::actualNodeIds($graph, 'route'), static fn (string $id): bool => ! str_starts_with($id, 'route:?:')));
    sort($ids, SORT_STRING);

    return $ids;
}

function bootstrapWith(string $routing): string
{
    return <<<PHP
    <?php

    use Illuminate\Foundation\Application;
    use Illuminate\Support\Facades\Route;

    return Application::configure(basePath: dirname(__DIR__))
        ->withRouting({$routing})
        ->create();
    PHP;
}

function routeFile(string ...$lines): string
{
    return "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\n".implode("\n", $lines)."\n";
}

// ------------------------------------------------------------------ then:

it('reads the routes a then: callback registers, with their group, prefix and file', function () {
    $graph = scanFixture(__DIR__.'/../../Fixtures/apps/multi-domain');

    $faq = $graph->node('route:GET:/{locale}/v2/faq');
    expect($faq)->not->toBeNull()
        ->and($faq->file)->toBe('routes/v2.php')->and($faq->line)->toBe(5)
        ->and($faq->meta)->not->toHaveKey('domain')->and($faq->meta)->not->toHaveKey('uri_unreadable')
        ->and($graph->node('route:GET:/faq')->line)->toBe(8);

    $middleware = collect($graph->edges())->first(fn ($e) => $e->type->value === 'protected_by' && $e->from === 'route:GET:/{locale}/v2/faq');
    expect($middleware->to)->toBe('middleware:group:web')
        ->and($middleware->confidence)->toBe(Confidence::Certain)
        ->and($middleware->evidence[0]->file)->toBe('bootstrap/app.php')
        ->and($middleware->evidence[0]->line)->toBe(10);
});

it('reads a then: arrow function, a route written inside the closure and a require', function () {
    $graph = scanTemp([
        'bootstrap/app.php' => bootstrapWith("web: __DIR__.'/../routes/web.php', then: function () {
            Route::view('/pricing', 'pricing');
            Route::domain('admin.example.test')->group(function () {
                Route::view('/users', 'admin.users');
            });
            require base_path('routes/extra.php');
        }"),
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
        'routes/extra.php' => routeFile("Route::view('/extra', 'extra');"),
    ]);

    expect(routeIdsOf($graph))->toBe([
        'route:GET:/extra', 'route:GET:/login', 'route:GET:/pricing', 'route:GET:admin.example.test/users',
    ]);
    // A route written in the closure is defined in bootstrap/app.php.
    expect($graph->node('route:GET:/pricing')->file)->toBe('bootstrap/app.php')->and($graph->node('route:GET:/pricing')->line)->toBe(8);

    $arrow = scanTemp([
        'bootstrap/app.php' => bootstrapWith("web: __DIR__.'/../routes/web.php', then: fn () => Route::prefix('shop')->group(base_path('routes/shop.php'))"),
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
        'routes/shop.php' => routeFile("Route::view('/cart', 'cart');"),
    ]);
    expect(routeIdsOf($arrow))->toBe(['route:GET:/login', 'route:GET:/shop/cart']);
});

it('keeps a non-literal domain and prefix of a then: group, as the route readers do', function () {
    $graph = scanTemp([
        'bootstrap/app.php' => bootstrapWith("web: __DIR__.'/../routes/web.php', then: function () {
            Route::domain(env('REPORTS_DOMAIN'))->group(base_path('routes/reports.php'));
            Route::prefix(config('shop.prefix'))->group(base_path('routes/account.php'));
            Route::prefix(Locale::prefix())->group(base_path('routes/offers.php'));
        }"),
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
        'routes/reports.php' => routeFile("Route::view('/reports', 'reports');"),
        'routes/account.php' => routeFile("Route::view('/settings', 'settings');"),
        'routes/offers.php' => routeFile("Route::view('/offers', 'offers');"),
    ]);

    expect(routeIdsOf($graph))->toBe([
        'route:GET:/login', 'route:GET:/{?}/offers', 'route:GET:/{config(shop.prefix)}/settings', 'route:GET:env(REPORTS_DOMAIN)/reports',
    ])->and($graph->node('route:GET:/{?}/offers')->meta['uri_unreadable'])->toBeTrue()
        ->and($graph->node('route:GET:env(REPORTS_DOMAIN)/reports')->meta['domain_source'])->toBe('env:REPORTS_DOMAIN');
});

it('skips a then: that is not a closure, and keeps web: and api:', function () {
    $graph = scanTemp([
        'bootstrap/app.php' => bootstrapWith("web: __DIR__.'/../routes/web.php', then: [ShopRoutes::class, 'register']"),
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
    ]);

    expect(routeIdsOf($graph))->toBe(['route:GET:/login']);
});

// ------------------------------------------------------------------ using:

it('reads a using: closure instead of web: and api:, as Laravel does', function () {
    $graph = scanTemp([
        'bootstrap/app.php' => bootstrapWith("web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', then: function () {
            Route::view('/ignored', 'ignored');
        }, using: function () {
            Route::middleware('api')->prefix('api')->group(base_path('routes/api.php'));
            Route::middleware('web')->prefix('{locale}')->group(base_path('routes/web.php'));
        }"),
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
        'routes/api.php' => routeFile("Route::get('/status', fn () => 'ok');"),
    ]);

    expect(routeIdsOf($graph))->toBe(['route:GET:/api/status', 'route:GET:/{locale}/login']);
});

it('falls back to web: and api: when using: cannot be read', function () {
    $graph = scanTemp([
        'bootstrap/app.php' => bootstrapWith("web: __DIR__.'/../routes/web.php', using: [ShopRoutes::class, 'register']"),
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
    ]);

    expect(routeIdsOf($graph))->toBe(['route:GET:/login']);
});

// ------------------------------------------------------- RouteServiceProvider

it('reads the route calls of a RouteServiceProvider and replaces the convention', function () {
    $graph = scanFixture(PROVIDER_FIXTURE);
    $expected = ExpectedGraph::fromFile(PROVIDER_FIXTURE.'/EXPECTED.md');

    $report = ExpectedGraph::diff('route', $expected->nodeIds('route'), ExpectedGraph::actualNodeIds($graph, 'route'));
    $report .= $expected->locationReport($graph, 'route');
    expect($report)->toBe('', "\n".$report)
        // routes/unlisted.php is loaded by nobody
        ->and($graph->node('route:GET:/never'))->toBeNull();
});

it('applies the groups of the provider: middleware with its line, prefix, domain and unreadable prefix', function () {
    $graph = scanFixture(PROVIDER_FIXTURE);
    $expected = ExpectedGraph::fromFile(PROVIDER_FIXTURE.'/EXPECTED.md');

    $report = '';
    foreach ($expected->rows('protected_by') as [$from, $to, $position, $evidence]) {
        $edge = collect($graph->edges())->first(fn ($e) => $e->type->value === 'protected_by' && $e->from === $from && $e->to === $to);
        $got = $edge === null ? 'missing' : $edge->evidence[0]->file.':'.$edge->evidence[0]->line.' '.$edge->confidence->value;
        if ($edge === null || (string) $edge->meta['position'] !== $position || $got !== "{$evidence} certain") {
            $report .= "  {$from} -> {$to}: expected position {$position} at {$evidence} certain, got {$got}\n";
        }
    }
    expect($report)->toBe('', "\n".$report)
        ->and($graph->node('route:GET:env(REPORTS_DOMAIN)/reports')->meta['domain_source'])->toBe('env:REPORTS_DOMAIN')
        ->and($graph->node('route:GET:/{config(shop.prefix)}/settings')->meta)->toMatchArray(['uri_unreadable' => true, 'prefix_source' => 'config:shop.prefix']);
});

it('reads the classic map() provider through the methods it calls, and nothing it does not call', function () {
    $provider = <<<'PHP'
    <?php

    namespace App\Providers;

    use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
    use Illuminate\Support\Facades\Route;

    class RouteServiceProvider extends ServiceProvider
    {
        protected $namespace = 'App\Http\Controllers';

        public function boot()
        {
            parent::boot();
        }

        public function map()
        {
            $this->mapApiRoutes();
            $this->mapWebRoutes();
            if (config('shop.beta')) {
                $this->mapBetaRoutes();
            }
        }

        protected function mapWebRoutes()
        {
            Route::group(['middleware' => 'web', 'namespace' => $this->namespace], function ($router) {
                require base_path('routes/web.php');
            });
        }

        protected function mapApiRoutes()
        {
            Route::prefix('api')->middleware('api')->namespace($this->namespace)->group(base_path('routes/api.php'));
        }

        protected function mapBetaRoutes()
        {
            Route::prefix('beta')->group(base_path('routes/beta.php'));
        }

        protected function mapForgottenRoutes()
        {
            Route::prefix('forgotten')->group(base_path('routes/forgotten.php'));
        }
    }
    PHP;

    $graph = scanTemp([
        'app/Providers/RouteServiceProvider.php' => $provider,
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
        'routes/api.php' => routeFile("Route::get('/status', fn () => 'ok');"),
        'routes/beta.php' => routeFile("Route::view('/preview', 'preview');"),
        'routes/forgotten.php' => routeFile("Route::view('/forgotten', 'forgotten');"),
    ]);

    // `mapBetaRoutes()` is called under an `if`; `mapForgottenRoutes()` is never called.
    expect(routeIdsOf($graph))->toBe(['route:GET:/api/status', 'route:GET:/beta/preview', 'route:GET:/login']);
    $web = collect($graph->edges())->first(fn ($e) => $e->type->value === 'protected_by' && $e->from === 'route:GET:/login');
    expect($web->confidence)->toBe(Confidence::Certain)->and($web->evidence[0]->file)->toBe('app/Providers/RouteServiceProvider.php');
});

it('reads a provider with another class name, and a loop of prefixes it cannot read', function () {
    $provider = <<<'PHP'
    <?php

    namespace App\Providers;

    use Illuminate\Foundation\Support\Providers\RouteServiceProvider;
    use Illuminate\Support\Facades\Route;

    class ShopRouteServiceProvider extends RouteServiceProvider
    {
        public function boot(): void
        {
            $this->routes(function () {
                foreach (['en', 'fr'] as $locale) {
                    Route::prefix($locale)->group(base_path('routes/localized.php'));
                }
            });
        }
    }
    PHP;

    $graph = scanTemp([
        'app/Providers/ShopRouteServiceProvider.php' => $provider,
        'routes/localized.php' => routeFile("Route::view('/offers', 'offers');"),
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
    ]);

    // The prefix is a variable: the route is never at a bare `/offers`, and the provider replaced the convention.
    expect(routeIdsOf($graph))->toBe(['route:GET:/{?}/offers'])
        ->and($graph->node('route:GET:/{?}/offers')->meta['uri_unreadable'])->toBeTrue();
});

// ------------------------------------------------- chains kept in variables

/** A provider whose `boot()` runs `$body` inside `$this->routes()`. */
function providerWith(string $body): string
{
    return <<<PHP
    <?php

    namespace App\Providers;

    use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
    use Illuminate\Support\Facades\Route;

    class RouteServiceProvider extends ServiceProvider
    {
        public function boot(): void
        {
            \$this->routes(function () {
    {$body}
            });
        }
    }
    PHP;
}

it('follows a group held in a variable, the way a provider spells a prefix and a domain', function () {
    $graph = scanTemp([
        'app/Providers/RouteServiceProvider.php' => providerWith(<<<'PHP'
                $admin = Route::middleware('admin')->prefix('erp');
                $admin->name('admin.')->group(base_path('routes/admin.php'));

                $shop = Route::domain('shop.example.test');
                $shopV2 = $shop->prefix('v2')->middleware('web');
                $shopV2->group(base_path('routes/v2.php'));
        PHP),
        'routes/admin.php' => routeFile("Route::view('/users', 'admin.users')->name('users');"),
        'routes/v2.php' => routeFile("Route::view('/faq', 'v2.faq');"),
    ]);

    expect(routeIdsOf($graph))->toBe(['route:GET:/erp/users', 'route:GET:shop.example.test/v2/faq'])
        ->and($graph->node('route:GET:/erp/users')->meta['name'])->toBe('admin.users');
    $edges = collect($graph->edges())->where('type.value', 'protected_by')->where('from', 'route:GET:shop.example.test/v2/faq')->pluck('to')->all();
    expect($edges)->toBe(['middleware:group:web']);
});

it('reads both chains of a variable that an if assigns again, and only the last when no if is involved', function () {
    $graph = scanTemp([
        'app/Providers/RouteServiceProvider.php' => providerWith(<<<'PHP'
                $v2 = Route::prefix(Locale::prefix().'/v2');
                if (isV2()) {
                    $v2 = Route::domain(env('V2_DOMAIN'))->prefix(Locale::current());
                }
                $v2->group(base_path('routes/v2.php'));

                $plain = Route::prefix('old');
                $plain = Route::prefix('new');
                $plain->group(base_path('routes/plain.php'));
        PHP),
        'routes/v2.php' => routeFile("Route::view('/faq', 'v2.faq');"),
        'routes/plain.php' => routeFile("Route::view('/page', 'page');"),
    ]);

    expect(routeIdsOf($graph))->toBe(['route:GET:/new/page', 'route:GET:/{?}/faq', 'route:GET:env(V2_DOMAIN)/{?}/faq']);
});

it('does not follow a variable that holds anything but group attributes, or one set in another method', function () {
    $graph = scanTemp([
        'app/Providers/RouteServiceProvider.php' => providerWith(<<<'PHP'
                $group = Route::prefix('one');
                $group->group(base_path('routes/a.php'));
                $group = somethingElse();
                $group->group(base_path('routes/b.php'));

                $current = Route::current();
                $current->get('/never', fn () => 1);
        PHP),
        'routes/a.php' => routeFile("Route::view('/a', 'a');"),
        'routes/b.php' => routeFile("Route::view('/b', 'b');"),
    ]);

    // A variable assigned something that is not a chain of group attributes is not followed, and nothing else is guessed.
    expect(routeIdsOf($graph))->toBe(['route:GET:/one/a']);
});

it('does not let a method see the variables of another', function () {
    $provider = <<<'PHP'
    <?php

    namespace App\Providers;

    use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
    use Illuminate\Support\Facades\Route;

    class RouteServiceProvider extends ServiceProvider
    {
        public function boot(): void
        {
            $this->routes(function () {
                $group = Route::prefix('one');
                $this->mapOther();
                $group->group(base_path('routes/a.php'));
            });
        }

        protected function mapOther(): void
        {
            $group->group(base_path('routes/b.php'));
        }
    }
    PHP;

    $graph = scanTemp([
        'app/Providers/RouteServiceProvider.php' => $provider,
        'routes/a.php' => routeFile("Route::view('/a', 'a');"),
        'routes/b.php' => routeFile("Route::view('/b', 'b');"),
    ]);

    expect(routeIdsOf($graph))->toBe(['route:GET:/one/a']);
});

it('reads a routes() callback written as an arrow function', function () {
    $provider = <<<'PHP'
    <?php

    namespace App\Providers;

    use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
    use Illuminate\Support\Facades\Route;

    class RouteServiceProvider extends ServiceProvider
    {
        public function boot(): void
        {
            $this->routes(fn () => Route::middleware('web')->prefix('shop')->group(base_path('routes/web.php')));
        }
    }
    PHP;

    $graph = scanTemp([
        'app/Providers/RouteServiceProvider.php' => $provider,
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
    ]);

    expect(routeIdsOf($graph))->toBe(['route:GET:/shop/login']);
});

it('does not read a provider that the app does not register', function () {
    $provider = file_get_contents(PROVIDER_FIXTURE.'/app/Providers/RouteServiceProvider.php');

    $graph = scanTemp([
        'app/Providers/RouteServiceProvider.php' => $provider,
        'config/app.php' => "<?php\n\nreturn ['providers' => [App\\Providers\\AppServiceProvider::class]];\n",
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
        'routes/v2.php' => routeFile("Route::view('/faq', 'v2.faq');"),
    ]);

    // Left over from an upgrade: only the convention is read, and its group is inferred.
    expect(routeIdsOf($graph))->toBe(['route:GET:/login']);
    $web = collect($graph->edges())->first(fn ($e) => $e->type->value === 'protected_by' && $e->from === 'route:GET:/login');
    expect($web->confidence)->toBe(Confidence::Inferred);
});

it('does not add the convention files a provider does not load', function () {
    $provider = <<<'PHP'
    <?php

    namespace App\Providers;

    use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
    use Illuminate\Support\Facades\Route;

    class RouteServiceProvider extends ServiceProvider
    {
        public function boot(): void
        {
            $this->routes(function () {
                Route::middleware('web')->prefix('shop')->group(base_path('routes/web.php'));
            });
        }
    }
    PHP;

    $graph = scanTemp([
        'app/Providers/RouteServiceProvider.php' => $provider,
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
        'routes/api.php' => routeFile("Route::get('/status', fn () => 'ok');"),
    ]);

    // Without the provider, `routes/web.php` would also be read at `/login` and `routes/api.php` at `/api/status`.
    expect(routeIdsOf($graph))->toBe(['route:GET:/shop/login']);
});

it('reads only the providers in app/Providers, not those of a module', function () {
    $provider = file_get_contents(PROVIDER_FIXTURE.'/app/Providers/RouteServiceProvider.php');

    $graph = scanTemp([
        'app/Modules/Shop/Providers/RouteServiceProvider.php' => str_replace('namespace App\\Providers;', 'namespace App\\Modules\\Shop\\Providers;', $provider),
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
        'routes/v2.php' => routeFile("Route::view('/faq', 'v2.faq');"),
    ]);

    expect(routeIdsOf($graph))->toBe(['route:GET:/login']);
});

it('reads a provider that bootstrap/providers.php lists', function () {
    $provider = file_get_contents(PROVIDER_FIXTURE.'/app/Providers/RouteServiceProvider.php');

    $graph = scanTemp([
        'app/Providers/RouteServiceProvider.php' => $provider,
        'bootstrap/providers.php' => "<?php\n\nreturn [App\\Providers\\RouteServiceProvider::class];\n",
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
        'routes/v2.php' => routeFile("Route::view('/faq', 'v2.faq');"),
    ]);

    expect(routeIdsOf($graph))->toBe(['route:GET:/login', 'route:GET:/{locale}/v2/faq', 'route:GET:env(V2_DOMAIN)/{locale}/v2/faq']);
});

it('keeps the convention when the provider has no route calls', function () {
    $provider = <<<'PHP'
    <?php

    namespace App\Providers;

    use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
    use Illuminate\Support\Facades\RateLimiter;

    class RouteServiceProvider extends ServiceProvider
    {
        public function boot(): void
        {
            RateLimiter::for('api', fn ($request) => null);
            $this->routes(function () {
                $this->loadSomething();
            });
        }
    }
    PHP;

    $graph = scanTemp([
        'app/Providers/RouteServiceProvider.php' => $provider,
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
        'routes/api.php' => routeFile("Route::get('/status', fn () => 'ok');"),
    ]);

    expect(routeIdsOf($graph))->toBe(['route:GET:/api/status', 'route:GET:/login']);
});

it('ignores a class that is not a RouteServiceProvider, whatever it says about routes', function () {
    $graph = scanTemp([
        'app/Providers/AppServiceProvider.php' => <<<'PHP'
        <?php

        namespace App\Providers;

        use Illuminate\Support\Facades\Route;
        use Illuminate\Support\ServiceProvider;

        // Not a RouteServiceProvider.
        class AppServiceProvider extends ServiceProvider
        {
            public function boot(): void
            {
                Route::view('/from-app-provider', 'x');
            }
        }
        PHP,
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
    ]);

    expect(routeIdsOf($graph))->toBe(['route:GET:/login']);
});

it('reads a route file once when withRouting and the provider both load it', function () {
    $provider = <<<'PHP'
    <?php

    namespace App\Providers;

    use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
    use Illuminate\Support\Facades\Route;

    class RouteServiceProvider extends ServiceProvider
    {
        public function boot(): void
        {
            $this->routes(function () {
                Route::middleware('web')->group(base_path('routes/web.php'));
                Route::middleware('web')->prefix('{locale}/v2')->group(base_path('routes/v2.php'));
            });
        }
    }
    PHP;

    $files = [
        'bootstrap/app.php' => bootstrapWith("web: __DIR__.'/../routes/web.php'"),
        'app/Providers/RouteServiceProvider.php' => $provider,
        'routes/web.php' => routeFile("Route::view('/login', 'login');"),
        'routes/v2.php' => routeFile("Route::view('/faq', 'v2.faq');"),
    ];

    $count = null;
    scanTemp($files, function (string $root) use (&$count): void {
        $count = array_map(static fn ($r) => $r->id(), (new StaticRouteReader)->read(ProjectFiles::for($root)));
        sort($count);
    });

    // `routes/web.php` is loaded by `web:` and by the provider (the middleware line differs): one route, not two.
    expect(array_count_values($count))->toBe(['route:GET:/login' => 1, 'route:GET:/{locale}/v2/faq' => 1]);
});

// ----------------------------------------------------------------- runtime

it('gives a booted route its static id, file and line when the provider registered it', function () {
    Route::view('/login', 'login')->name('login');
    Route::get('/api/status', fn () => 'ok');
    Route::view('/{locale}/v2/faq', 'v2.faq');
    // `REPORTS_DOMAIN` has a value here, and `shop.prefix` is `fr` (a route under an unreadable prefix is matched by name).
    Route::domain('reports.example.test')->group(fn () => Route::view('/reports', 'reports'));
    Route::prefix('fr')->group(fn () => Route::view('/settings', 'settings')->name('settings'));

    $graph = new Graph;
    (new RouteExtractor(new RuntimeRouteReader(app()->make('router'), PROVIDER_FIXTURE)))->extract(ProjectFiles::for(PROVIDER_FIXTURE), $graph);

    expect($graph->node('route:GET:/login')->line)->toBe(5)
        ->and($graph->node('route:GET:/login')->file)->toBe('routes/web.php')
        ->and($graph->node('route:GET:/api/status')->line)->toBe(5)
        ->and($graph->node('route:GET:/{locale}/v2/faq')->file)->toBe('routes/v2.php')
        ->and($graph->node('route:GET:env(REPORTS_DOMAIN)/reports')->line)->toBe(5)
        ->and($graph->node('route:GET:/{config(shop.prefix)}/settings')->line)->toBe(5)
        ->and($graph->node('route:GET:reports.example.test/reports'))->toBeNull()
        ->and($graph->node('route:GET:/fr/settings'))->toBeNull();
});
