<?php

namespace Mapit\Support;

/**
 * The form of a plural translation line (`{1} :count item|[2,*] :count items`, `item|items`) that
 * Laravel's `trans_choice` would pick, worked out without running anything. It follows
 * `Illuminate\Translation\MessageSelector`: a `{n}` or `[from,to]` condition wins, otherwise the
 * segment is picked by the plural rule of the locale. As in Laravel, the locale is matched as written
 * (`en`, `en_US`; not `en-US` or `es_419`), and a locale the table does not list gets index 0, the first segment.
 */
final class PluralForm
{
    /** The locales of each rule, as `MessageSelector::getPluralIndex()` lists them. */
    private const LOCALES = [
        'none' => [
            'az', 'az_AZ', 'bo', 'bo_CN', 'bo_IN', 'dz', 'dz_BT', 'id', 'id_ID', 'ja', 'ja_JP', 'jv', 'ka', 'ka_GE',
            'km', 'km_KH', 'kn', 'kn_IN', 'ko', 'ko_KR', 'ms', 'ms_MY', 'th', 'th_TH', 'tr', 'tr_CY',
            'tr_TR', 'vi', 'vi_VN', 'zh', 'zh_CN', 'zh_HK', 'zh_SG', 'zh_TW',
        ],
        'two' => [
            'af', 'af_ZA', 'bn', 'bn_BD', 'bn_IN', 'bg', 'bg_BG', 'ca', 'ca_AD', 'ca_ES', 'ca_FR', 'ca_IT', 'da',
            'da_DK', 'de', 'de_AT', 'de_BE', 'de_CH', 'de_DE', 'de_LI', 'de_LU', 'el', 'el_CY', 'el_GR',
            'en', 'en_AG', 'en_AU', 'en_BW', 'en_CA', 'en_DK', 'en_GB', 'en_HK', 'en_IE', 'en_IN', 'en_NG',
            'en_NZ', 'en_PH', 'en_SG', 'en_US', 'en_ZA', 'en_ZM', 'en_ZW', 'eo', 'eo_US', 'es', 'es_AR',
            'es_BO', 'es_CL', 'es_CO', 'es_CR', 'es_CU', 'es_DO', 'es_EC', 'es_ES', 'es_GT', 'es_HN',
            'es_MX', 'es_NI', 'es_PA', 'es_PE', 'es_PR', 'es_PY', 'es_SV', 'es_US', 'es_UY', 'es_VE', 'et',
            'et_EE', 'eu', 'eu_ES', 'eu_FR', 'fa', 'fa_IR', 'fi', 'fi_FI', 'fo', 'fo_FO', 'fur', 'fur_IT',
            'fy', 'fy_DE', 'fy_NL', 'gl', 'gl_ES', 'gu', 'gu_IN', 'ha', 'ha_NG', 'he', 'he_IL', 'hu',
            'hu_HU', 'is', 'is_IS', 'it', 'it_CH', 'it_IT', 'ku', 'ku_TR', 'lb', 'lb_LU', 'ml', 'ml_IN',
            'mn', 'mn_MN', 'mr', 'mr_IN', 'nah', 'nb', 'nb_NO', 'ne', 'ne_NP', 'nl', 'nl_AW', 'nl_BE',
            'nl_NL', 'nn', 'nn_NO', 'no', 'om', 'om_ET', 'om_KE', 'or', 'or_IN', 'pa', 'pa_IN', 'pa_PK',
            'pap', 'pap_AN', 'pap_AW', 'pap_CW', 'ps', 'ps_AF', 'pt', 'pt_BR', 'pt_PT', 'so', 'so_DJ',
            'so_ET', 'so_KE', 'so_SO', 'sq', 'sq_AL', 'sq_MK', 'sv', 'sv_FI', 'sv_SE', 'sw', 'sw_KE',
            'sw_TZ', 'ta', 'ta_IN', 'ta_LK', 'te', 'te_IN', 'tk', 'tk_TM', 'ur', 'ur_IN', 'ur_PK', 'zu',
            'zu_ZA',
        ],
        'zero_one' => [
            'am', 'am_ET', 'bh', 'fil', 'fil_PH', 'fr', 'fr_BE', 'fr_CA', 'fr_CH', 'fr_FR', 'fr_LU', 'gun', 'hi',
            'hi_IN', 'hy', 'hy_AM', 'ln', 'ln_CD', 'mg', 'mg_MG', 'nso', 'nso_ZA', 'ti', 'ti_ER', 'ti_ET',
            'wa', 'wa_BE', 'xbr',
        ],
        'ru' => [
            'be', 'be_BY', 'bs', 'bs_BA', 'hr', 'hr_HR', 'ru', 'ru_RU', 'ru_UA', 'sr', 'sr_ME', 'sr_RS', 'uk', 'uk_UA',
        ],
        'cs' => [
            'cs', 'cs_CZ', 'sk', 'sk_SK',
        ],
        'ga' => [
            'ga', 'ga_IE',
        ],
        'lt' => [
            'lt', 'lt_LT',
        ],
        'sl' => [
            'sl', 'sl_SI',
        ],
        'mk' => [
            'mk', 'mk_MK',
        ],
        'mt' => [
            'mt', 'mt_MT',
        ],
        'lv' => [
            'lv', 'lv_LV',
        ],
        'pl' => [
            'pl', 'pl_PL',
        ],
        'cy' => [
            'cy', 'cy_GB',
        ],
        'ro' => [
            'ro', 'ro_RO',
        ],
        'ar' => [
            'ar', 'ar_AE', 'ar_BH', 'ar_DZ', 'ar_EG', 'ar_IN', 'ar_IQ', 'ar_JO', 'ar_KW', 'ar_LB', 'ar_LY', 'ar_MA',
            'ar_OM', 'ar_QA', 'ar_SA', 'ar_SD', 'ar_SS', 'ar_SY', 'ar_TN', 'ar_YE',
        ],
    ];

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

    /** `MessageSelector::getPluralIndex()`. */
    private static function index(string $locale, int $n): int
    {
        $mod10 = $n % 10;
        $mod100 = $n % 100;

        return match (self::rule($locale)) {
            'two' => $n === 1 ? 0 : 1,
            'zero_one' => $n <= 1 ? 0 : 1,
            'ru' => $mod10 === 1 && $mod100 !== 11 ? 0 : ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 10 || $mod100 >= 20) ? 1 : 2),
            'cs' => $n === 1 ? 0 : ($n >= 2 && $n <= 4 ? 1 : 2),
            'ga' => $n === 1 ? 0 : ($n === 2 ? 1 : 2),
            'lt' => $mod10 === 1 && $mod100 !== 11 ? 0 : ($mod10 >= 2 && ($mod100 < 10 || $mod100 >= 20) ? 1 : 2),
            'sl' => $mod100 === 1 ? 0 : ($mod100 === 2 ? 1 : ($mod100 === 3 || $mod100 === 4 ? 2 : 3)),
            'mk' => $mod10 === 1 ? 0 : 1,
            'mt' => $n === 1 ? 0 : ($n === 0 || ($mod100 > 1 && $mod100 < 11) ? 1 : ($mod100 > 10 && $mod100 < 20 ? 2 : 3)),
            'lv' => $n === 0 ? 0 : ($mod10 === 1 && $mod100 !== 11 ? 1 : 2),
            'pl' => $n === 1 ? 0 : ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14) ? 1 : 2),
            'cy' => $n === 1 ? 0 : ($n === 2 ? 1 : ($n === 8 || $n === 11 ? 2 : 3)),
            'ro' => $n === 1 ? 0 : ($n === 0 || ($mod100 > 0 && $mod100 < 20) ? 1 : 2),
            'ar' => $n === 0 ? 0 : ($n === 1 ? 1 : ($n === 2 ? 2 : ($mod100 >= 3 && $mod100 <= 10 ? 3 : ($mod100 >= 11 && $mod100 <= 99 ? 4 : 5)))),
            default => 0,
        };
    }

    private static function rule(string $locale): ?string
    {
        foreach (self::LOCALES as $rule => $locales) {
            if (in_array($locale, $locales, true)) {
                return (string) $rule;
            }
        }

        return null;
    }
}
