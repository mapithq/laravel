<?php

namespace Mapit\Support;

/**
 * A scan holds the whole graph and its JSON in memory, which on a large app
 * passes PHP's default 128M. Like Composer and PHPStan, the scan raises the
 * limit for its own process; a higher or unlimited setting is left alone.
 */
final class MemoryLimit
{
    public static function atLeast(string $minimum): void
    {
        $current = self::bytes((string) ini_get('memory_limit'));

        if ($current !== -1 && $current < self::bytes($minimum)) {
            @ini_set('memory_limit', $minimum);
        }
    }

    /** php.ini size ("128M", "1G", "-1") in bytes; -1 means unlimited. */
    public static function bytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return -1;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
