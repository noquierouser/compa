<?php

namespace Noquierouser\Compa\Support;

use Illuminate\Support\Str;
use Normalizer;

/**
 * The palette's default text normalization. A project can replace it with
 * CommandPalettePlugin::normalizeUsing(), for example to match the exact
 * folding of a precomputed search column in its database.
 */
class SearchText
{
    /**
     * @var array<string, string>
     */
    public const array REPLACEMENTS = [
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a', 'å' => 'a',
        'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
        'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o', 'ø' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
        'ñ' => 'n', 'ç' => 'c',
        'ł' => 'l', 'đ' => 'd', 'ß' => 'ss', 'æ' => 'ae', 'œ' => 'oe', 'ı' => 'i',
        '´' => "'", '`' => "'", '’' => "'",
    ];

    /**
     * Lowercase, without accents and with a single kind of apostrophe, so the
     * match ignores case and accents even on databases (such as SQLite) that
     * only fold unaccented letters and treat "Ñ" and "ñ" as different.
     */
    public static function fold(string $text): string
    {
        $text = Str::lower(Str::squish($text));

        // Splits every other accented letter into the letter and its mark, and drops the mark.
        if (class_exists(Normalizer::class)) {
            $text = preg_replace('/\p{Mn}+/u', '', Normalizer::normalize($text, Normalizer::FORM_D) ?: $text) ?? $text;
        }

        return strtr($text, self::REPLACEMENTS);
    }
}
