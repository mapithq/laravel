<?php

namespace Mapit\Support;

/**
 * The form of a plural translation line (`{1} :count item|[2,*] :count items`, `item|items`) that
 * Laravel's `trans_choice` would give, worked out without running anything. It follows
 * `Illuminate\Translation\MessageSelector`: a `{n}` or `[from,to]` condition wins, otherwise the
 * segment is picked by the locale's plural rule. A locale the rules do not list gets the first segment,
 * as in Laravel.
 */
final class PluralForm
{
    /**
     * @param  int|null  $count  null when the call's count is not a literal: the last form is shown
     */
    public static function choose(string $line, ?int $count, string $locale = 'en'): string
    {
        $segments = explode('|', $line);
        if ($count === null) {
            return trim(self::strip((string) end($segments)));
        }
        foreach ($segments as $segment) {
            $value = self::extract($segment, $count);
            if ($value !== null) {
                return trim($value);
            }
        }
        $stripped = array_map(self::strip(...), $segments);
        $index = self::index($locale, abs($count));

        return trim(count($stripped) === 1 || ! isset($stripped[$index]) ? $stripped[0] : $stripped[$index]);
    }

    /** Puts a literal count in for `:count` (also `:COUNT` and `:Count`, as Laravel does). */
    public static function withCount(string $text, ?int $count): string
    {
        return $count === null ? $text : str_replace([':count', ':COUNT', ':Count'], (string) $count, $text);
    }

    private static function extract(string $segment, int $count): ?string
    {
        if (preg_match('/^\s*[\{\[]\s*([-?\d|*,\.*]*)\s*[\}\]](.*)/s', $segment, $m) !== 1) {
            return null;
        }
        if (str_contains($m[1], ',')) {
            [$from, $to] = explode(',', $m[1], 2);
            if (($to === '*' && $count >= (float) $from)
                || ($from === '*' && $count <= (float) $to)
                || ($count >= (float) $from && $count <= (float) $to)) {
                return $m[2];
            }
        }

        return $m[1] == $count ? $m[2] : null;
    }

    private static function strip(string $segment): string
    {
        return (string) preg_replace('/^\s*[\{\[]\s*[-?\d|*,\.*]*\s*[\}\]]/', '', $segment);
    }

    /** `MessageSelector::getPluralIndex()`, by language (a region does not change the rule). */
    private static function index(string $locale, int $n): int
    {
        $language = strtolower((string) preg_split('/[_-]/', $locale)[0]);
        $mod10 = $n % 10;
        $mod100 = $n % 100;

        return match (true) {
            in_array($language, ['az', 'bo', 'dz', 'id', 'ja', 'jv', 'ka', 'km', 'kn', 'ko', 'ms', 'th', 'tr', 'vi', 'zh'], true) => 0,
            in_array($language, ['af', 'bn', 'bg', 'ca', 'da', 'de', 'el', 'en', 'eo', 'es', 'et', 'eu', 'fa', 'fi', 'fo', 'fur', 'fy', 'gl', 'gu', 'ha', 'he', 'hu', 'is', 'it', 'ku', 'lb', 'ml', 'mn', 'mr', 'nah', 'nb', 'ne', 'nl', 'nn', 'no', 'om', 'or', 'pa', 'pap', 'ps', 'pt', 'so', 'sq', 'sv', 'sw', 'ta', 'te', 'tk', 'ur', 'zu'], true) => $n === 1 ? 0 : 1,
            in_array($language, ['am', 'bh', 'fil', 'fr', 'gun', 'hi', 'hy', 'ln', 'mg', 'nso', 'ti', 'wa', 'xbr'], true) => $n <= 1 ? 0 : 1,
            in_array($language, ['be', 'bs', 'hr', 'ru', 'sr', 'uk'], true) => $mod10 === 1 && $mod100 !== 11 ? 0 : ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 10 || $mod100 >= 20) ? 1 : 2),
            in_array($language, ['cs', 'sk'], true) => $n === 1 ? 0 : ($n >= 2 && $n <= 4 ? 1 : 2),
            $language === 'ga' => $n === 1 ? 0 : ($n === 2 ? 1 : 2),
            $language === 'lt' => $mod10 === 1 && $mod100 !== 11 ? 0 : ($mod10 >= 2 && ($mod100 < 10 || $mod100 >= 20) ? 1 : 2),
            $language === 'sl' => $mod100 === 1 ? 0 : ($mod100 === 2 ? 1 : ($mod100 === 3 || $mod100 === 4 ? 2 : 3)),
            $language === 'mk' => $mod10 === 1 ? 0 : 1,
            $language === 'mt' => $n === 1 ? 0 : ($n === 0 || ($mod100 > 1 && $mod100 < 11) ? 1 : ($mod100 > 10 && $mod100 < 20 ? 2 : 3)),
            $language === 'lv' => $n === 0 ? 0 : ($mod10 === 1 && $mod100 !== 11 ? 1 : 2),
            $language === 'pl' => $n === 1 ? 0 : ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14) ? 1 : 2),
            $language === 'cy' => $n === 1 ? 0 : ($n === 2 ? 1 : ($n === 8 || $n === 11 ? 2 : 3)),
            $language === 'ro' => $n === 1 ? 0 : ($n === 0 || ($mod100 > 0 && $mod100 < 20) ? 1 : 2),
            $language === 'ar' => $n === 0 ? 0 : ($n === 1 ? 1 : ($n === 2 ? 2 : ($mod100 >= 3 && $mod100 <= 10 ? 3 : ($mod100 >= 11 && $mod100 <= 99 ? 4 : 5)))),
            default => 0,
        };
    }
}
