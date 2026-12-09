<?php

use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Support\Translations;

const TRANSLATIONS_APP = __DIR__.'/../../Fixtures/apps/translations';

it('reads Laravel PHP and JSON language files and client locale files', function () {
    $t = Translations::for(ProjectFiles::for(TRANSLATIONS_APP));

    expect($t->find('admin.queue.approve'))->toBe('Approve')
        ->and($t->find('Save changes'))->toBe('Save changes')
        ->and($t->find('account.invoice'))->toBe('Invoice')
        ->and($t->find('no.such.key'))->toBeNull();
});

it('prefers the app default locale, then English, then any other', function () {
    $t = Translations::for(ProjectFiles::for(TRANSLATIONS_APP));

    expect($t->locale())->toBe('ar')
        ->and($t->find('admin.queue.inspect'))->toBe('فحص الحساب')
        ->and($t->find('admin.queue.approve'))->toBe('Approve')
        ->and($t->find('admin.ar_only'))->toBe('نص عربي فقط');
});

it('skips values that are not plain strings', function () {
    $t = Translations::for(ProjectFiles::for(TRANSLATIONS_APP));

    expect($t->find('admin.dynamic'))->toBeNull();
});

it('is empty for an app with no language files', function () {
    $t = Translations::for(ProjectFiles::for(__DIR__.'/../../Fixtures/apps/shop'));

    expect($t->isEmpty())->toBeTrue()->and($t->find('x.y'))->toBeNull();
});
