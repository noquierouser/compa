<?php

namespace Noquierouser\Compa\Support;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * The texts of the palette. A regional locale without its own texts, such as
 * "es_CL", uses those of its language before the fallback locale.
 */
class Text
{
    /**
     * @param  array<string, mixed>  $replace
     */
    public static function get(string $key, array $replace = [], ?int $count = null): string
    {
        $key = 'compa::palette.'.$key;
        $locale = self::locale($key);

        return $count === null
            ? (string) __($key, $replace, $locale)
            : trans_choice($key, $count, $replace, $locale);
    }

    private static function locale(string $key): ?string
    {
        $locale = app()->getLocale();
        $language = Str::before(str_replace('-', '_', $locale), '_');

        return $language !== $locale && ! Lang::has($key, $locale, false) && Lang::has($key, $language, false)
            ? $language
            : null;
    }
}
