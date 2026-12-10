<?php

namespace Mapit\Support;

/** Opens a local file with the system's default application. No shell is involved. */
class BrowserOpener
{
    public function open(string $path): bool
    {
        $command = match (PHP_OS_FAMILY) {
            'Darwin' => ['open', $path],
            // The Windows handler is unreliable with forward or mixed slashes.
            'Windows' => ['rundll32', 'url.dll,FileProtocolHandler', str_replace('/', '\\', $path)],
            default => ['xdg-open', $path],
        };
        $null = ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'];

        try {
            $process = @proc_open($command, [1 => $null, 2 => $null], $pipes);
        } catch (\Throwable) {
            return false;
        }

        return is_resource($process) && proc_close($process) === 0;
    }
}
