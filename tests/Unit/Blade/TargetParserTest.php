<?php

use Mapit\Blade\Target;
use Mapit\Blade\TargetParser;
use Mapit\Support\StaticFiles;

function assetParser(): TargetParser
{
    return new TargetParser(null, null, new StaticFiles(__DIR__.'/../../Fixtures/apps/blade/public'));
}

it('reads a literal path to a file as a static file', function (string $value, string $path) {
    $target = assetParser()->parse($value);

    expect($target->kind)->toBe(Target::ASSET)->and($target->value)->toBe($path);
})->with([
    ['/images/logo.png', '/images/logo.png'],
    ['files/terms.pdf?download=1', '/files/terms.pdf'],
    ["{{ url('files/terms.pdf') }}", '/files/terms.pdf'],
    ["{{ secure_url('/files/terms.pdf') }}", '/files/terms.pdf'],
    ['/storage/invoices/1', '/storage/invoices/1'],
    ['/downloads/price-list', '/downloads/price-list'],
]);

it('keeps a path that may be a route as a URI', function (string $value) {
    expect(assetParser()->parse($value)->kind)->toBe(Target::URI);
})->with(['/sitemap.xml', '/feed.json', '/orders', '/downloads/other', '/']);

it('reads every literal as a URI when it does not know the app', function () {
    expect((new TargetParser)->parse('/images/logo.png')->kind)->toBe(Target::URI);
});

it('gives no target to asset(), secure_asset() and mix()', function (string $value) {
    expect(assetParser()->parse($value))->toBeNull();
})->with(["{{ asset('x.png') }}", "{{ secure_asset('x.png') }}", "{{ mix('css/app.css') }}"]);

it('finds a static file in the branch of a ternary', function () {
    $target = assetParser()->parse("{{ \$a ? '/images/a.png' : route('home') }}");

    expect($target->kind)->toBe(Target::DYNAMIC)
        ->and(array_map(static fn (Target $t): string => $t->kind, $target->choices))->toBe([Target::ASSET, Target::NAME]);
});
