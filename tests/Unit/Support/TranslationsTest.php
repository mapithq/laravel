<?php

use Mapit\Support\ProjectFiles;
use Mapit\Support\Translations;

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

const LABEL_CALLS_APP = __DIR__.'/../../Fixtures/apps/label-calls';

it('finds, for a Laravel call, only what Laravel reads', function () {
    $t = Translations::for(ProjectFiles::for(LABEL_CALLS_APP));

    expect($t->findInLaravel('orders.approve'))->toBe(['Approve order', 'en'])
        ->and($t->findInLaravel('Save'))->toBe(['Save changes', 'en'])
        ->and($t->findInLaravel('Close'))->toBeNull() // a client locale file, which Laravel does not read
        ->and($t->findInLaravel('approve'))->toBeNull() // a group key needs its group
        ->and($t->find('Close'))->toBe('Schliessen'); // the client path is unchanged
});

it('falls back to the framework lang files, which the app files override', function () {
    $root = sys_get_temp_dir().'/mapit-lang-'.bin2hex(random_bytes(4));
    $framework = $root.'/vendor/laravel/framework/src/Illuminate/Translation/lang/en';
    mkdir($framework, 0777, true);
    mkdir($root.'/lang/en', 0777, true);
    file_put_contents($framework.'/pagination.php', "<?php\nreturn ['previous' => '&laquo; Previous', 'next' => 'Next &raquo;'];");
    file_put_contents($root.'/lang/en/pagination.php', "<?php\nreturn ['next' => 'Onwards'];");
    mkdir($root.'/lang/vendor/pkg/en', 0777, true); // a package's override is `pkg::messages.hi`, not `messages.hi`
    file_put_contents($root.'/lang/vendor/pkg/en/messages.php', "<?php\nreturn ['hi' => 'Hello'];");

    $t = Translations::for(ProjectFiles::for($root));

    expect($t->findInLaravel('pagination.previous'))->toBe(['&laquo; Previous', 'en'])
        ->and($t->findInLaravel('pagination.next'))->toBe(['Onwards', 'en'])
        ->and($t->findInLaravel('messages.hi'))->toBeNull()
        ->and($t->findInLaravel('pkg/en/messages.hi'))->toBeNull()
        ->and($t->find('pagination.previous'))->toBeNull(); // not part of the client lookup
});

it('says which locale a line comes from', function () {
    $t = Translations::for(ProjectFiles::for(TRANSLATIONS_APP));

    expect($t->findInLaravel('admin.queue.inspect'))->toBe(['فحص الحساب', 'ar'])
        ->and($t->findInLaravel('admin.queue.approve'))->toBe(['Approve', 'en']);
});
