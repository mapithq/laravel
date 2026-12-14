<?php

use Mapit\Support\PluralForm;

it('picks the form Laravel picks', function (string $line, ?int $count, string $locale, string $expected) {
    expect(PluralForm::choose($line, $count, $locale))->toBe($expected);
})->with([
    'a number condition, one' => ['{1} :count item|[2,*] :count items', 1, 'en', ':count item'],
    'a range, open end' => ['{1} :count item|[2,*] :count items', 3, 'en', ':count items'],
    'a zero condition' => ['{0} none|{1} one|[2,*] many', 0, 'en', 'none'],
    'a range with two ends' => ['[1,4] a few|[5,*] many', 4, 'en', 'a few'],
    'an open start' => ['[*,0] none|[1,*] some', 0, 'en', 'none'],
    'spaces in the condition' => ['{ 1 } one| [ 2,* ] more', 2, 'en', 'more'],
    'plain forms, one' => ['item|items', 1, 'en', 'item'],
    'plain forms, many' => ['item|items', 5, 'en', 'items'],
    'plain forms, zero' => ['item|items', 0, 'en', 'items'],
    'one plain form' => ['items', 4, 'en', 'items'],
    'the default locale is English' => ['item|items', 2, 'en_US', 'items'],
    'a region Laravel lists' => ['item|items', 2, 'pt_BR', 'items'],
    'a locale written with a dash is not listed: first form' => ['item|items', 2, 'en-US', 'item'],
    'a region Laravel does not list: first form' => ['item|items', 2, 'es_419', 'item'],
    'French counts zero as one' => ['item|items', 0, 'fr', 'item'],
    'a language with one form' => ['item|items', 5, 'ja', 'item'],
    'an unknown locale gets the first form, as in Laravel' => ['item|items', 5, 'xx', 'item'],
    'Arabic zero' => ['zero|one|two|few|many|other', 0, 'ar', 'zero'],
    'Arabic one' => ['zero|one|two|few|many|other', 1, 'ar', 'one'],
    'Arabic two' => ['zero|one|two|few|many|other', 2, 'ar', 'two'],
    'Arabic few' => ['zero|one|two|few|many|other', 7, 'ar', 'few'],
    'Arabic many' => ['zero|one|two|few|many|other', 25, 'ar', 'many'],
    'Arabic other' => ['zero|one|two|few|many|other', 100, 'ar', 'other'],
    'Arabic with two forms falls back to the first' => ['item|items', 25, 'ar', 'item'],
    'Russian' => ['one|few|many', 22, 'ru', 'few'],
    'a negative count' => ['item|items', -1, 'en', 'item'],
    'no count: the last form' => ['{1} :count item|[2,*] :count items', null, 'en', ':count items'],
    'no count, plain forms' => ['item|items', null, 'en', 'items'],
    'no count, one form' => ['items', null, 'en', 'items'],
]);

it('puts a known count in for :count', function () {
    expect(PluralForm::withCount(':count items, :COUNT, :Count', 3))->toBe('3 items, 3, 3')
        ->and(PluralForm::withCount(':count items', null))->toBe(':count items');
});
