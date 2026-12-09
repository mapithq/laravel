<?php

use AbdullahDheir\Mapit\Detect\FrontendTool;
use AbdullahDheir\Mapit\Detect\StackDetector;

const STACKS = __DIR__.'/../../Fixtures/stacks';
const SHOP = __DIR__.'/../../Fixtures/apps/shop';

it('detects the shop fixture as plain Laravel 12 on Vite', function () {
    $stack = (new StackDetector)->detect(SHOP);

    expect($stack->laravelVersion)->toBe('^12.0')
        ->and($stack->laravelMajor)->toBe(12)
        ->and($stack->hasLivewire)->toBeFalse()
        ->and($stack->hasFilament)->toBeFalse()
        ->and($stack->hasInertia)->toBeFalse()
        ->and($stack->hasVue)->toBeFalse()
        ->and($stack->hasReact)->toBeFalse()
        ->and($stack->frontendTool)->toBe(FrontendTool::Vite);
});

it('detects Livewire and Filament, preferring the exact version from composer.lock', function () {
    $stack = (new StackDetector)->detect(STACKS.'/livewire-filament');

    expect($stack->hasLivewire)->toBeTrue()
        ->and($stack->hasFilament)->toBeTrue()
        ->and($stack->laravelVersion)->toBe('11.44.2')
        ->and($stack->laravelMajor)->toBe(11)
        ->and($stack->frontendTool)->toBe(FrontendTool::None);
});

it('detects Inertia with Vue', function () {
    $stack = (new StackDetector)->detect(STACKS.'/inertia-vue');

    expect($stack->hasInertia)->toBeTrue()
        ->and($stack->hasVue)->toBeTrue()
        ->and($stack->hasReact)->toBeFalse()
        ->and($stack->frontendTool)->toBe(FrontendTool::Vite);
});

it('detects Inertia with React on Mix and takes the lowest major of a constraint', function () {
    $stack = (new StackDetector)->detect(STACKS.'/inertia-react-mix');

    expect($stack->hasInertia)->toBeTrue()
        ->and($stack->hasReact)->toBeTrue()
        ->and($stack->hasVue)->toBeFalse()
        ->and($stack->frontendTool)->toBe(FrontendTool::Mix)
        ->and($stack->laravelMajor)->toBe(10);
});

it('returns an empty stack for a folder without manifests', function () {
    $dir = sys_get_temp_dir().'/mapit-empty-'.bin2hex(random_bytes(4));
    mkdir($dir);

    $stack = (new StackDetector)->detect($dir);
    rmdir($dir);

    expect($stack->laravelVersion)->toBeNull()
        ->and($stack->laravelMajor)->toBeNull()
        ->and($stack->frontendTool)->toBe(FrontendTool::None)
        ->and($stack->hasLivewire)->toBeFalse();
});

it('never throws on malformed manifests', function () {
    $stack = (new StackDetector)->detect(STACKS.'/malformed');

    expect($stack->laravelVersion)->toBeNull()
        ->and($stack->frontendTool)->toBe(FrontendTool::None);
});

it('enables the Inertia server side only when inertia-laravel is a Composer dependency', function () {
    $server = (new StackDetector)->detect(STACKS.'/inertia-vue');
    $clientOnly = (new StackDetector)->detect(STACKS.'/inertia-react-mix');

    expect($server->hasInertiaServer)->toBeTrue()
        ->and($server->inertiaMajor)->toBe(2)
        ->and($clientOnly->hasInertia)->toBeTrue()
        ->and($clientOnly->hasInertiaServer)->toBeFalse()
        ->and($clientOnly->inertiaMajor)->toBeNull()
        ->and((new StackDetector)->detect(SHOP)->hasInertiaServer)->toBeFalse();
});

it('lists every Inertia client in package.json, current and legacy names', function () {
    $dir = sys_get_temp_dir().'/mapit-clients-'.bin2hex(random_bytes(4));
    mkdir($dir);
    file_put_contents($dir.'/package.json', json_encode(['dependencies' => [
        '@inertiajs/inertia-react' => '^0.11', '@inertiajs/svelte' => '^2.0', '@inertiajs/vue3' => '^2.0', 'svelte' => '^5.0',
    ]]));

    $stack = (new StackDetector)->detect($dir);
    unlink($dir.'/package.json');
    rmdir($dir);

    expect($stack->inertiaClients)->toBe(['vue3', 'react', 'svelte'])
        ->and($stack->hasSvelte)->toBeTrue()
        ->and((new StackDetector)->detect(STACKS.'/inertia-vue')->inertiaClients)->toBe(['vue3'])
        ->and((new StackDetector)->detect(SHOP)->inertiaClients)->toBe([]);
});
