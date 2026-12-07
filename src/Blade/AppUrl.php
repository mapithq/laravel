<?php

namespace AbdullahDheir\Mapit\Blade;

use AbdullahDheir\Mapit\Support\ProjectFiles;

/**
 * The app's own base URL, so a full link to it is not mistaken for an external one.
 * Only `APP_URL` is read from `.env`; nothing else in it is looked at or kept.
 */
final class AppUrl
{
    public static function of(ProjectFiles $files): ?string
    {
        foreach ([
            '.env' => '/^\s*APP_URL\s*=\s*["\']?([^"\'\s#]+)/m',
            // The default in `'url' => env('APP_URL', '…')`, or a literal.
            'config/app.php' => '/[\'"]url[\'"]\s*=>\s*(?:env\(\s*[\'"]APP_URL[\'"]\s*,\s*)?[\'"]([^\'"]+)[\'"]/',
        ] as $file => $pattern) {
            if (is_file($files->path($file)) && preg_match($pattern, $files->read($file), $m)) {
                return $m[1];
            }
        }

        return null;
    }
}
