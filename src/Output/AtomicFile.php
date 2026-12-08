<?php

namespace AbdullahDheir\Mapit\Output;

final class AtomicFile
{
    /**
     * Writes next to the target, then renames: readers never see a half-written file.
     * PHP's warnings are silenced so that failures reach the caller as one exception.
     *
     * @throws \RuntimeException
     */
    public static function write(string $path, string $contents): void
    {
        $dir = dirname($path);
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new \RuntimeException("Cannot create directory {$dir}.");
        }

        $tmp = $dir.'/.'.basename($path).'.'.bin2hex(random_bytes(4)).'.tmp';
        if (@file_put_contents($tmp, $contents) === false || ! @rename($tmp, $path)) {
            @unlink($tmp);
            throw new \RuntimeException("Cannot write {$path}.");
        }
    }
}
