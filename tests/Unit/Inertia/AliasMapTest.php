<?php

use AbdullahDheir\Mapit\Inertia\AliasMap;

it('reads Vite aliases written as a path, path.resolve or a file URL', function () {
    $vite = <<<'JS'
    export default defineConfig({
        resolve: {
            alias: {
                '@': '/resources/js',
                '~': path.resolve(__dirname, 'resources', 'assets'),
                'lib': fileURLToPath(new URL('./resources/js/lib', import.meta.url)),
                'x': someFunction(),
            },
        },
    })
    JS;

    expect(AliasMap::fromVite($vite))->toBe(['@' => 'resources/js', '~' => 'resources/assets', 'lib' => 'resources/js/lib']);
});

it('reads the array form of the Vite alias option', function () {
    expect(AliasMap::fromVite("resolve: { alias: [{ find: '@', replacement: '/resources/js' }] }"))->toBe(['@' => 'resources/js']);
});

it('reads tsconfig paths, with comments and trailing commas', function () {
    $tsconfig = <<<'JSON'
    {
        // the app
        "compilerOptions": {
            "baseUrl": ".",
            "paths": {
                "@/*": ["./resources/js/*"], /* wildcard */
                "ziggy-js": ["./vendor/tightenco/ziggy"],
            },
        },
    }
    JSON;

    expect(AliasMap::fromTsconfig($tsconfig))->toBe(['@' => 'resources/js']);
});

it('resolves aliases and relative paths against the app root, and not package names', function () {
    $map = new AliasMap(['@' => 'resources/js']);

    expect($map->resolve('@/Pages/', 'resources/js/app.js'))->toBe('resources/js/Pages/')
        ->and($map->resolve('./Pages/Home', 'resources/js/app.js'))->toBe('resources/js/Pages/Home')
        ->and($map->resolve('../shared/x', 'resources/js/Pages/Home.vue'))->toBe('resources/js/shared/x')
        ->and($map->resolve('vue', 'resources/js/app.js'))->toBeNull()
        ->and($map->resolve('../../../../etc/passwd', 'resources/js/app.js'))->toBeNull();
});

it('defaults @ to resources/js when no config says otherwise', function () {
    expect((new AliasMap)->all())->toBe(['@' => 'resources/js']);
});
