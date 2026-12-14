<?php

namespace Mapit\Support;

use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Return_;
use Throwable;

/**
 * The text behind a translation key, read from the app's language files without running
 * anything: Laravel's `lang/{locale}.json` and `lang/{locale}/{file}.php` (also under
 * `resources/lang`), and the `.json` locale files of a client (vue-i18n, i18next).
 *
 * A key is looked up in the app's default locale (`config/app.php`), then English, then any other
 * locale in name order. Only plain strings count; a value built in code is left out.
 *
 * `findInLaravel()` looks only where Laravel itself looks, for a Blade `__()` call: the app's `lang/` (or
 * `resources/lang/`) files under their own group name, then the framework's own `en` files (`auth`, `pagination`,
 * `passwords`, `validation`) when `vendor/` is installed. A client's locale JSON and an unprefixed group key are not used.
 */
final class Translations
{
    private const LOCALE = '/^[a-z]{2,3}(?:[-_][A-Za-z0-9]{2,4})?$/';

    private const FRAMEWORK = 'vendor/laravel/framework/src/Illuminate/Translation/lang';

    private const LARAVEL_FILE = '#^(?:resources/)?lang/([^/]+?)(?:\.json|/(.+)\.php)$#';

    /**
     * @param  array<string, array<string, string>>  $byLocale  locale => key => text
     * @param  array<string, array<string, string>>  $laravel  the same, from the files Laravel reads, keys as Laravel names them
     */
    private function __construct(private readonly array $byLocale, private readonly string $default, private readonly array $laravel = []) {}

    public static function for(ProjectFiles $files): self
    {
        $byLocale = [];
        $laravel = [];
        foreach ($files->translations() as $file) {
            $parsed = str_ends_with($file, '.json') ? self::json($files, $file) : self::php($files, $file);
            if ($parsed === null) {
                continue;
            }
            [$locale, $prefix, $values] = $parsed;
            if (preg_match(self::LARAVEL_FILE, $file, $m) === 1 && $m[1] === $locale) {
                $group = isset($m[2]) ? $m[2].'.' : '';
                foreach ($values as $key => $text) {
                    $laravel[$locale][$group.$key] ??= $text;
                }
            }
            foreach ($values as $key => $text) {
                $byLocale[$locale][$prefix.$key] ??= $text;
                if ($prefix !== '') {
                    $byLocale[$locale][$key] ??= $text; // a client namespace file is also read without its name
                }
            }
        }

        // The framework's files come last: the app's own lines win, as in Laravel's loader.
        foreach (glob($files->path(self::FRAMEWORK.'/en').'/*.php') ?: [] as $path) {
            $parsed = self::php($files, self::FRAMEWORK.'/en/'.basename($path));
            foreach ($parsed[2] ?? [] as $key => $text) {
                $laravel['en'][$parsed[1].$key] ??= $text;
            }
        }

        return new self($byLocale, self::defaultLocale($files), $laravel);
    }

    public function isEmpty(): bool
    {
        return $this->byLocale === [];
    }

    /** The locale a key is looked up in first: the app's own, when it has language files. */
    public function locale(): string
    {
        return $this->order()[0] ?? $this->default;
    }

    public function find(string $key): ?string
    {
        foreach ($this->order() as $locale) {
            if (isset($this->byLocale[$locale][$key])) {
                return $this->byLocale[$locale][$key];
            }
        }

        return null;
    }

    /**
     * The text Laravel would print for a key, and the locale it comes from; null when Laravel would print the key.
     *
     * @return array{0: string, 1: string}|null
     */
    public function findInLaravel(string $key): ?array
    {
        foreach ($this->order($this->laravel) as $locale) {
            if (isset($this->laravel[$locale][$key])) {
                return [$this->laravel[$locale][$key], $locale];
            }
        }

        return null;
    }

    /**
     * @param  array<string, array<string, string>>|null  $byLocale
     * @return list<string>
     */
    private function order(?array $byLocale = null): array
    {
        $locales = array_keys($byLocale ?? $this->byLocale);
        sort($locales, SORT_STRING);
        $first = array_values(array_filter([$this->default, 'en'], static fn (string $l): bool => in_array($l, $locales, true)));

        return array_values(array_unique([...$first, ...$locales]));
    }

    /** @return array{0: string, 1: string, 2: array<string, string>}|null */
    private static function json(ProjectFiles $files, string $file): ?array
    {
        $data = json_decode($files->read($file), true);
        if (! is_array($data)) {
            return null;
        }
        [$locale, $prefix] = self::where($file);

        return $locale === null ? null : [$locale, $prefix, self::flatten($data)];
    }

    /** @return array{0: string, 1: string, 2: array<string, string>}|null */
    private static function php(ProjectFiles $files, string $file): ?array
    {
        [$locale, $prefix] = self::where($file);
        if ($locale === null) {
            return null;
        }
        try {
            foreach ($files->stmts($file) as $stmt) {
                if ($stmt instanceof Return_ && $stmt->expr instanceof Array_) {
                    return [$locale, $prefix, self::flatten(self::literal($stmt->expr))];
                }
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    /** @return array<string, mixed> the string keys of an array literal; a value that is not a literal is null */
    private static function literal(Array_ $array): array
    {
        $out = [];
        foreach ($array->items as $item) {
            if (! $item->key instanceof String_) {
                continue;
            }
            $out[$item->key->value] = match (true) {
                $item->value instanceof String_ => $item->value->value,
                $item->value instanceof Array_ => self::literal($item->value),
                default => null,
            };
        }

        return $out;
    }

    /** @return array<string, string> dotted key => text, plain strings only */
    private static function flatten(array $data, string $prefix = ''): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $out[$prefix.$key] = $value;
            } elseif (is_array($value)) {
                $out += self::flatten($value, $prefix.$key.'.');
            }
        }

        return $out;
    }

    /**
     * The locale a language file is for, and the key prefix its own name adds:
     * `lang/en.json` => en; `lang/en/admin.php` => en, `admin.`; `locales/en/common.json` => en, `common.`.
     *
     * @return array{0: string|null, 1: string}
     */
    private static function where(string $file): array
    {
        $parts = explode('/', $file);
        $name = pathinfo((string) array_pop($parts), PATHINFO_FILENAME);
        if (preg_match(self::LOCALE, $name) === 1) {
            return [$name, ''];
        }
        foreach (array_reverse($parts) as $dir) {
            if (preg_match(self::LOCALE, $dir) === 1) {
                return [$dir, $name.'.'];
            }
        }

        return [null, ''];
    }

    private static function defaultLocale(ProjectFiles $files): string
    {
        if (is_file($files->path('config/app.php'))
            && preg_match('/[\'"]locale[\'"]\s*=>\s*(?:env\([^,)]+,\s*)?[\'"]([A-Za-z_-]+)[\'"]/', $files->read('config/app.php'), $m) === 1) {
            return $m[1];
        }

        return 'en';
    }
}
