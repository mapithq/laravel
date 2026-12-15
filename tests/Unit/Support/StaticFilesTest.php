<?php

use Mapit\Support\StaticFiles;

const STATIC_FILES_APP = __DIR__.'/../../Fixtures/apps/blade';

it('knows a file by its extension', function (string $path) {
    expect((new StaticFiles)->isAsset($path))->toBeTrue();
})->with([
    '/images/logo.png', 'files/terms.pdf', '/fonts/a.woff2', '/docs/a.docx', '/dl/a.zip', '/a/b.mp3', '/a/b.mp4',
    '/css/app.css', '/js/app.js', '/js/app.js.map', '/robots.txt', '/exports/orders.csv',
]);

it('ignores the case of the extension, a query string and a fragment', function (string $path) {
    expect((new StaticFiles)->isAsset($path))->toBeTrue();
})->with(['/images/LOGO.PNG', '/files/a.PdF', '/files/a.pdf?download=1', '/files/a.pdf#page=2', '/files/a.pdf/']);

it('knows the folders Laravel serves from public', function (string $path) {
    expect((new StaticFiles)->isAsset($path))->toBeTrue();
})->with(['/storage/invoices/1', '/build/assets/app-1a2b', '/vendor/telescope/app']);

it('leaves json, xml, rss, ics, paths without an extension and a folder in another case to the files that exist', function (string $path) {
    expect((new StaticFiles)->isAsset($path))->toBeFalse();
})->with(['/feed.json', '/sitemap.xml', '/feed.rss', '/calendar.ics', '/downloads/price-list', '/orders', '/', '', '/storage', '/orders/{order}/invoice', '/Storage/a', '/BUILD/app']);

it('counts a file that exists under public, whatever its name', function () {
    $files = new StaticFiles(STATIC_FILES_APP.'/public');

    expect($files->isAsset('/downloads/price-list'))->toBeTrue()
        ->and($files->isAsset('/downloads/price-list?v=2'))->toBeTrue()
        ->and($files->file('/downloads/price-list'))->toBe('public/downloads/price-list')
        ->and($files->isAsset('/downloads'))->toBeFalse() // a folder is not a file
        ->and($files->isAsset('/downloads/other'))->toBeFalse()
        ->and($files->file('/images/logo.png'))->toBeNull(); // an asset by extension, but not on disk
});

it('does not read outside public', function () {
    $files = new StaticFiles(STATIC_FILES_APP.'/public');

    expect($files->file('/../composer.json'))->toBeNull()
        ->and($files->isAsset('/../composer'))->toBeFalse();
});
