<?php

use AbdullahDheir\Mapit\Inertia\AliasMap;
use AbdullahDheir\Mapit\Inertia\PageResolver;
use AbdullahDheir\Mapit\Support\ProjectFiles;

/**
 * Builds a throwaway app from `path => contents` and resolves page names in it.
 *
 * @param  array<string, string>  $files
 */
function inertiaApp(array $files): PageResolver
{
    $root = sys_get_temp_dir().'/mapit-inertia-'.bin2hex(random_bytes(4));
    foreach ($files as $path => $contents) {
        @mkdir(dirname("{$root}/{$path}"), 0777, true);
        file_put_contents("{$root}/{$path}", $contents);
    }
    $project = ProjectFiles::for($root);
    inertiaTempRoots($root);

    return new PageResolver($project, AliasMap::for($project));
}

/** The folders made so far; with no argument, hands them over and forgets them. @return list<string> */
function inertiaTempRoots(?string $add = null): array
{
    static $roots = [];
    if ($add !== null) {
        $roots[] = $add;

        return $roots;
    }
    [$all, $roots] = [$roots, []];

    return $all;
}

afterEach(function () {
    foreach (inertiaTempRoots() as $root) {
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($root);
    }
});

it('follows the template string of the app resolver, in any directory', function () {
    $resolver = inertiaApp([
        'resources/js/app.js' => "resolve: (name) => resolvePageComponent(`./screens/\${name}.vue`, import.meta.glob('./screens/**/*.vue'))",
        'resources/js/screens/Orders/Index.vue' => '<template/>',
    ]);

    expect($resolver->resolve('Orders/Index'))->toBe(['file' => 'resources/js/screens/Orders/Index.vue', 'via' => 'resolver']);
});

it('resolves an alias and a string concatenation in the resolver', function () {
    $alias = inertiaApp([
        'resources/js/app.ts' => 'resolve: (name) => import(`@/Views/${name}.tsx`)',
        'resources/js/Views/Home.tsx' => 'export default () => null',
    ]);
    $concat = inertiaApp([
        'resources/js/app.jsx' => "resolve: (name) => import('./Pages/' + name + '.jsx')",
        'resources/js/Pages/Home.jsx' => 'export default () => null',
    ]);

    expect($alias->resolve('Home'))->toBe(['file' => 'resources/js/Views/Home.tsx', 'via' => 'resolver'])
        ->and($concat->resolve('Home'))->toBe(['file' => 'resources/js/Pages/Home.jsx', 'via' => 'resolver']);
});

it('tries every extension when the resolver names none, and a suffix such as /Index', function () {
    $resolver = inertiaApp([
        'resources/js/app.js' => 'resolve: (name) => require(`./Pages/${name}`)',
        'resources/js/Pages/Home.svelte' => '<h1>Home</h1>',
    ]);
    $folder = inertiaApp([
        'resources/js/app.js' => 'resolve: (name) => import(`./Pages/${name}/Index.vue`)',
        'resources/js/Pages/Blog/Index.vue' => '<template/>',
    ]);

    expect($resolver->resolve('Home')['file'])->toBe('resources/js/Pages/Home.svelte')
        ->and($folder->resolve('Blog')['file'])->toBe('resources/js/Pages/Blog/Index.vue');
});

it('falls back to resources/js/Pages and says it was a convention', function () {
    // Two apps: `Pages` and `pages` are one folder on a case-insensitive disk.
    $upper = inertiaApp(['resources/js/Pages/Home.vue' => '<template/>']);
    $lower = inertiaApp(['resources/js/pages/About.vue' => '<template/>']);

    expect($upper->resolve('Home'))->toBe(['file' => 'resources/js/Pages/Home.vue', 'via' => 'convention'])
        ->and($lower->resolve('About'))->toBe(['file' => 'resources/js/pages/About.vue', 'via' => 'convention']);
});

it('keeps the directory case it finds, so Pages and pages differ on every system', function () {
    $resolver = inertiaApp([
        'resources/js/app.js' => 'resolve: (name) => import(`./Pages/${name}.vue`)',
        'resources/js/pages/Home.vue' => '<template/>',
    ]);

    // The resolver names `Pages`, which is not there: the only match is the lower-case convention.
    expect($resolver->resolve('Home'))->toBe(['file' => 'resources/js/pages/Home.vue', 'via' => 'convention']);
});

it('gives null for a component with no file, and for an app with no front end', function () {
    $resolver = inertiaApp(['resources/js/Pages/Home.vue' => '<template/>']);
    $empty = inertiaApp(['composer.json' => '{}']);

    expect($resolver->resolve('Legal/Terms'))->toBeNull()
        ->and($empty->resolve('Home'))->toBeNull();
});
