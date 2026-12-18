<?php

namespace Noquierouser\Compa;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * A single row in the palette: a title, where it goes and how it looks.
 */
final readonly class PaletteItem
{
    public function __construct(
        public string $title,
        public string $url,
        public string|BackedEnum|Htmlable|null $icon = Heroicon::OutlinedDocument,
        public ?string $detail = null,
        public bool $opensInNewTab = false,
    ) {}
}
