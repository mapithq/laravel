<?php

namespace Mapit\Support;

/**
 * Tells a link to a file in `public/` from a link to a route (ADR 0041). Pure: the only
 * look at the disk is whether a file exists under the app's `public/` folder.
 *
 * A path is a static file when its last segment has a known file extension, when it sits
 * under a folder Laravel serves from `public/` (`storage/`, `build/`, `vendor/`), or when
 * the file exists. `json`, `xml`, `rss`, `ics` and paths without an extension are often
 * routes, so they count only by the last rule.
 */
final class StaticFiles
{
    /** Extensions that name a file, not a page. */
    private const EXTENSIONS = [
        'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'avif', 'ico', 'bmp', 'tif', 'tiff',
        'woff', 'woff2', 'ttf', 'otf', 'eot',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf',
        'zip', 'gz', 'tgz', 'tar', 'rar', '7z',
        'mp3', 'wav', 'ogg', 'm4a', 'flac',
        'mp4', 'webm', 'mov', 'avi', 'mkv', 'm4v',
        'css', 'js', 'map', 'txt', 'csv',
    ];

    /** Folders Laravel serves from `public/`; their content may not be in git. */
    private const FOLDERS = ['storage', 'build', 'vendor'];

    /** @param  string|null  $public  absolute path of the app's `public/` folder, when known */
    public function __construct(private readonly ?string $public = null) {}

    public static function of(ProjectFiles $files): self
    {
        return new self($files->root().DIRECTORY_SEPARATOR.'public');
    }

    /** @param  string  $path  a URL path; a query string, a fragment and slashes at the ends are ignored */
    public function isAsset(string $path): bool
    {
        $path = self::clean($path);
        if ($path === '') {
            return false;
        }
        $segments = explode('/', $path);
        $extension = strtolower(pathinfo(end($segments), PATHINFO_EXTENSION));

        return in_array($extension, self::EXTENSIONS, true)
            || (count($segments) > 1 && in_array(strtolower($segments[0]), self::FOLDERS, true))
            || $this->file($path) !== null;
    }

    /** The file as a path from the app root (`public/files/a.pdf`) when it exists. */
    public function file(string $path): ?string
    {
        $path = self::clean($path);
        if ($this->public === null || $path === '' || in_array('..', explode('/', $path), true)) {
            return null;
        }

        return is_file($this->public.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path))
            ? "public/{$path}"
            : null;
    }

    private static function clean(string $path): string
    {
        return trim(preg_split('/[?#]/', $path)[0], '/');
    }
}
