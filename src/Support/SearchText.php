<?php

namespace Noquierouser\Compa\Support;

use Illuminate\Support\Str;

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
        '´' => "'", '`' => "'", '’' => "'",
    ];

    /**
     * Lowercase, without accents and with a single kind of apostrophe, so the
     * match ignores case and accents even on databases (such as SQLite) that
     * only fold unaccented letters and treat "Ñ" and "ñ" as different.
     */
    public static function fold(string $text): string
    {
        return strtr(Str::lower(Str::squish($text)), self::REPLACEMENTS);
    }
}
