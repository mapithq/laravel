<?php

use Mapit\Support\AppFunctions;
use Mapit\Support\NameWrapper;
use Mapit\Support\NameWrapperReader;
use Mapit\Support\ProjectFiles;

/**
 * An app whose `app/helpers.php` holds $php, and whose composer.json autoloads `$autoload`.
 *
 * @param  list<string>|null  $autoload
 */
function helperApp(string $php, ?array $autoload = null, array $more = []): ProjectFiles
{
    $root = sys_get_temp_dir().'/mapit-helpers-'.bin2hex(random_bytes(6));
    mkdir("{$root}/app", 0777, true);
    file_put_contents("{$root}/app/helpers.php", "<?php\n{$php}");
    foreach ($more as $path => $contents) {
        @mkdir(dirname("{$root}/{$path}"), 0777, true);
        file_put_contents("{$root}/{$path}", $contents);
    }
    file_put_contents("{$root}/composer.json", json_encode(['autoload' => ['files' => $autoload ?? ['app/helpers.php']]]));

    register_shutdown_function(static function () use ($root): void {
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($root);
    });

    return ProjectFiles::for($root);
}

function wrapper(string $php, string $function, string $sink = 'view', ?array $autoload = null): ?NameWrapper
{
    $functions = AppFunctions::of(helperApp($php, $autoload));
    $declaration = $functions->find($function);

    return $declaration === null ? null : NameWrapperReader::read($functions, $declaration, $sink);
}

it('reads a plain view wrapper and builds the name from a literal', function () {
    $w = wrapper("function xv(string \$v, \$d = [], \$m = []) { return view('panel.'.\$v, \$d, \$m); }", 'xv');

    expect($w)->not->toBeNull()
        ->and($w->prefix)->toBe('panel.')->and($w->plain)->toBeTrue()->and($w->name('orders.index'))->toBe('panel.orders.index')
        ->and($w->name(''))->toBeNull();
});

it('does not call a view wrapper plain when anything but one return of literals and the name is in it', function (string $body) {
    $w = wrapper("function pfx() { return 'panel.'; } function xv(\$v) { {$body} }", 'xv');

    expect($w)->not->toBeNull()->and($w->plain)->toBeFalse();
})->with([
    'a local assignment' => ['$v = \'panel.\'.$v; return view($v);'],
    'a prefix from a function' => ['return view(pfx().$v);'],
    'a config default' => ['return view(config(\'k\', \'panel.\').$v);'],
]);

it('reads a wrapper whose prefix is an app function that returns one literal, or a config default', function () {
    $php = "function pfx() { return 'panel'; } function a(\$n) { return view(pfx().'.'.\$n); } function b(\$n) { return view(config('shop.p', 'panel.').\$n); }";

    expect(wrapper($php, 'a')->name('x.y'))->toBe('panel.x.y')
        ->and(wrapper($php, 'b')->name('x.y'))->toBe('panel.x.y');
});

it('reads an env default like a config default, in the wrapper or in the prefix function', function () {
    $php = "function pfx() { return env('SHOP_PREFIX', 'panel'); } function a(\$n) { return view(pfx().'.'.\$n); } function b(\$n) { return view(env('SHOP_PREFIX', 'panel.').\$n); }";

    expect(wrapper($php, 'a')->name('x.y'))->toBe('panel.x.y')
        ->and(wrapper($php, 'a')->plain)->toBeFalse()
        ->and(wrapper($php, 'b')->name('x.y'))->toBe('panel.x.y');
});

it('knows the shape of a wrapper whose prefix it cannot read, and builds no name from it', function (string $php) {
    $w = wrapper($php, 'a');

    expect($w)->not->toBeNull()
        ->and($w->prefixUnreadable)->toBeTrue()->and($w->plain)->toBeFalse()
        ->and($w->name('x.y'))->toBeNull();
})->with([
    'a function with two statements' => ["function pfx() { \$p = 'panel'; return \$p; } function a(\$n) { return view(pfx().'.'.\$n); }"],
    'a function with a parameter' => ["function pfx(\$x) { return 'panel'; } function a(\$n) { return view(pfx().'.'.\$n); }"],
    'a function that does something before it returns' => ["function pfx() { logger('x'); return 'panel'; } function a(\$n) { return view(pfx().'.'.\$n); }"],
    'a function that returns a call' => ["function pfx() { return auth()->getDefaultDriver(); } function a(\$n) { return view(pfx().'.'.\$n); }"],
    'env without a default' => ["function a(\$n) { return view(env('SHOP_PREFIX').\$n); }"],
    'env with a variable default' => ["function pfx() { return env('SHOP_PREFIX', \$x); } function a(\$n) { return view(pfx().\$n); }"],
    'env with a named argument' => ["function a(\$n) { return view(env(key: 'K', default: 'p.').\$n); }"],
    'config without a default' => ["function a(\$n) { return view(config('shop.p').\$n); }"],
    'config with a non-literal default' => ["function a(\$n) { return view(config('shop.p', \$x).\$n); }"],
    'an unknown function' => ['function a($n) { return view(nothere().$n); }'],
]);

it('does not read a function that does more than build the name', function (string $body) {
    expect(wrapper("function a(\$n, \$when = true) { {$body} }", 'a'))->toBeNull();
})->with([
    'a condition' => ['if ($when) { return view(\'panel.\'.$n); } return null;'],
    'a ternary' => ['return $when ? view(\'panel.\'.$n) : abort(404);'],
    'a call on the name' => ['return view(\'panel.\'.strtoupper($n));'],
    'text after the name' => ['return view(\'panel.\'.$n.\'.index\');'],
    'a chained call' => ['return view(\'panel.\'.$n)->with(\'a\', 1);'],
    'another function' => ['return render(\'panel.\'.$n);'],
    'a second statement' => ['logger($n); return view(\'panel.\'.$n);'],
    'a name that is not the first parameter' => ['return view(\'panel.\'.$when);'],
    'no return' => ['view(\'panel.\'.$n);'],
]);

it('does not read a function whose first parameter is variadic, by reference or missing', function (string $signature) {
    expect(wrapper("function a({$signature}) { return view('panel.'.\$n); }", 'a'))->toBeNull();
})->with(['', '...$n', '&$n']);

it('does not read a function declared twice, or one in a file composer does not autoload', function () {
    $twice = "function a(\$n) { return view('one.'.\$n); } if (! function_exists('b')) { function b(\$n) { return view('x.'.\$n); } }";
    $files = helperApp($twice, ['app/helpers.php', 'app/more.php'], ['app/more.php' => "<?php\nfunction a(\$n) { return view('two.'.\$n); }"]);
    $functions = AppFunctions::of($files);

    expect($functions->find('a'))->toBeNull()
        ->and($functions->find('b'))->not->toBeNull()
        ->and(wrapper($twice, 'a', autoload: ['other.php']))->toBeNull();
});

it('finds functions in a namespace and in a function_exists guard, and ignores vendor and outside paths', function () {
    $php = "namespace App; function a(\$n) { return view('p.'.\$n); }";
    $more = ['vendor/x/helpers.php' => "<?php\nfunction v(\$n) { return view('v.'.\$n); }", 'up.php' => "<?php\nfunction u() {}"];
    $functions = AppFunctions::of(helperApp($php, ['./app/helpers.php', 'vendor/x/helpers.php', '../up.php', '/etc/passwd', 5], $more));

    expect($functions->find('A'))->not->toBeNull()
        ->and($functions->find('v'))->toBeNull()
        ->and($functions->find('u'))->toBeNull();
});

it('reads Route::has around route(), and the parameters it passes on', function () {
    $php = "function r(\$n, \$x = [], \$abs = true) { \$n = 'panel.'.\$n; return Route::has(\$n) ? route(\$n, \$x, \$abs) : ''; }";
    $w = wrapper($php, 'r', 'route');

    expect($w->guarded)->toBeTrue()->and($w->paramsIndex)->toBe(1)->and($w->plain)->toBeFalse()
        ->and($w->name('orders.show'))->toBe('panel.orders.show');
});

it('does not read a guarded route wrapper whose guard looks at another name, or whose else is not empty', function (string $return) {
    expect(wrapper("function r(\$n, \$x = []) { {$return} }", 'r', 'route'))->toBeNull();
})->with([
    'another name' => ['return Route::has(\'panel.\'.$n) ? route($n, $x) : \'\';'],
    'another else' => ['return Route::has($n) ? route($n, $x) : \'#\';'],
    'another condition' => ['return Other::has($n) ? route($n, $x) : \'\';'],
    'has with no argument' => ['return Route::has() ? route($n, $x) : \'\';'],
]);

it('reads the strip of a prefix the name already has, as the code would run it', function () {
    $strip = static fn (string $replace): string => "function r(\$n) { \$n = Str::startsWith(\$n, 'panel.') ? str_replace('panel.', '{$replace}', \$n) : \$n; \$n = 'panel.'.\$n; return route(\$n); }";

    $clean = wrapper($strip(''), 'r', 'route');
    $spaced = wrapper($strip(' '), 'r', 'route');

    expect($clean->name('orders.show'))->toBe('panel.orders.show')
        ->and($clean->name('panel.orders.show'))->toBe('panel.orders.show')
        ->and($spaced->name('orders.show'))->toBe('panel.orders.show')
        ->and($spaced->name('panel.orders.show'))->toBeNull();
});

it('gives the name as built when the strip step leaves a space, and only then', function () {
    $strip = static fn (string $replace): string => "function r(\$n) { \$n = Str::startsWith(\$n, 'panel.') ? str_replace('panel.', '{$replace}', \$n) : \$n; \$n = 'panel.'.\$n; return route(\$n); }";
    $clean = wrapper($strip(''), 'r', 'route');
    $spaced = wrapper($strip(' '), 'r', 'route');

    expect($spaced->deadName('panel.orders.show'))->toBe('panel. orders.show')
        ->and($spaced->deadName('orders.show'))->toBeNull()
        ->and($spaced->deadName(''))->toBeNull()
        ->and($clean->deadName('panel.orders.show'))->toBeNull()
        ->and($clean->name('panel.orders.show'))->toBe('panel.orders.show');
});

it('does not read a strip of one prefix that adds another', function () {
    $php = "function r(\$n) { \$n = Str::startsWith(\$n, 'a.') ? str_replace('a.', '', \$n) : \$n; \$n = 'b.'.\$n; return route(\$n); }";

    expect(wrapper($php, 'r', 'route'))->toBeNull();
});

it('does not read a strip that is not applied to the first parameter, or whose branches differ', function (string $line) {
    $php = "function r(\$n, \$o = '') { \$n = {$line}; \$n = 'a.'.\$n; return route(\$n); }";

    expect(wrapper($php, 'r', 'route'))->toBeNull();
})->with([
    'another variable tested' => ['Str::startsWith($o, \'a.\') ? str_replace(\'a.\', \'\', $n) : $n'],
    'another subject replaced' => ['Str::startsWith($n, \'a.\') ? str_replace(\'a.\', \'\', $o) : $n'],
    'another else' => ['Str::startsWith($n, \'a.\') ? str_replace(\'a.\', \'\', $n) : $o'],
    'another search' => ['Str::startsWith($n, \'a.\') ? str_replace(\'b.\', \'\', $n) : $n'],
    'a different function' => ['Str::contains($n, \'a.\') ? str_replace(\'a.\', \'\', $n) : $n'],
]);

it('finds a wrapper with the plain sink only', function () {
    $php = "function a(\$n) { return view('p.'.\$n); }";

    expect(wrapper($php, 'a', 'route'))->toBeNull()
        ->and(wrapper("function a(\$n) { return route('p.'.\$n); }", 'a'))->toBeNull();
});

it('finds functions in every branch of a function_exists guard', function () {
    $php = "if (! function_exists('a')) { function a(\$n) { return view('p.'.\$n); } } elseif (true) { function b(\$n) { return view('p.'.\$n); } } else { function c(\$n) { return view('p.'.\$n); } }";
    $functions = AppFunctions::of(helperApp($php));

    expect($functions->find('a'))->not->toBeNull()
        ->and($functions->find('b'))->not->toBeNull()
        ->and($functions->find('c'))->not->toBeNull();
});

it('reads Route::has around route() only, never around view()', function () {
    $php = "function r(\$n) { return Route::has(\$n) ? view(\$n) : ''; } function v(\$n) { return Route::has('p.'.\$n) ? view('p.'.\$n) : ''; }";

    expect(wrapper($php, 'r'))->toBeNull()
        ->and(wrapper($php, 'v'))->toBeNull();
});

it('does not read a strip whose str_replace has a fourth argument', function () {
    $php = "function r(\$n) { \$n = Str::startsWith(\$n, 'a.') ? str_replace('a.', '', \$n, \$count) : \$n; \$n = 'a.'.\$n; return route(\$n); }";

    expect(wrapper($php, 'r', 'route'))->toBeNull();
});

it('hands on as route parameters only a parameter after the name', function () {
    $second = wrapper("function r(\$n, \$x = []) { return route('p.'.\$n, \$x); }", 'r', 'route');
    $third = wrapper("function r(\$n, \$a = 1, \$x = []) { return route('p.'.\$n, \$x); }", 'r', 'route');
    $same = wrapper("function r(\$n) { return route('p.'.\$n, \$n); }", 'r', 'route');
    $none = wrapper("function r(\$n, \$x = []) { return route('p.'.\$n, ['a' => 1]); }", 'r', 'route');

    expect($second->paramsIndex)->toBe(1)->and($third->paramsIndex)->toBe(2)
        ->and($same->paramsIndex)->toBeNull()->and($none->paramsIndex)->toBeNull();
});

it('says whether a route wrapper checks Route::has', function () {
    $guarded = wrapper("function r(\$n) { return Route::has('p.'.\$n) ? route('p.'.\$n) : ''; }", 'r', 'route');
    $plain = wrapper("function r(\$n) { return route('p.'.\$n); }", 'r', 'route');

    expect($guarded->guarded)->toBeTrue()->and($plain->guarded)->toBeFalse();
});

it('strips a prefix the name starts with, and not one in the middle of it', function () {
    $php = "function r(\$n) { \$n = Str::startsWith(\$n, 'panel.') ? str_replace('panel.', '', \$n) : \$n; \$n = 'panel.'.\$n; return route(\$n); }";
    $w = wrapper($php, 'r', 'route');

    expect($w->name('orders.show'))->toBe('panel.orders.show')
        ->and($w->name('panel.orders.show'))->toBe('panel.orders.show')
        ->and($w->name('orders.panel.show'))->toBe('panel.orders.panel.show')
        ->and($w->name('panel.orders.panel.show'))->toBe('panel.orders.show');
});
