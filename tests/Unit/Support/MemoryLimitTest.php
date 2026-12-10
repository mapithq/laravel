<?php

use Mapit\Support\MemoryLimit;

it('reads php.ini sizes in bytes', function (string $value, int $bytes) {
    expect(MemoryLimit::bytes($value))->toBe($bytes);
})->with([
    ['128M', 128 * 1024 * 1024],
    ['512m', 512 * 1024 * 1024],
    ['1G', 1024 * 1024 * 1024],
    ['2048K', 2048 * 1024],
    ['134217728', 134217728],
    ['-1', -1],
]);

it('raises a lower limit and leaves a higher or unlimited one alone', function () {
    $original = ini_get('memory_limit');

    try {
        // PHP refuses a limit below what the suite already uses, so stay high.
        ini_set('memory_limit', '1G');
        MemoryLimit::atLeast('2G');
        expect(ini_get('memory_limit'))->toBe('2G');

        ini_set('memory_limit', '3G');
        MemoryLimit::atLeast('2G');
        expect(ini_get('memory_limit'))->toBe('3G');

        ini_set('memory_limit', '-1');
        MemoryLimit::atLeast('2G');
        expect(ini_get('memory_limit'))->toBe('-1');
    } finally {
        ini_set('memory_limit', $original);
    }
});
