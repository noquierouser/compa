# Compa

A VS Code-style command palette for Filament panels: a fixed search bar in the top
bar, opened with `Ctrl`/`⌘`+`K`, that finds **actions**, **pages** and **records**.
Records come from each resource's global search, so results already respect your
permissions, ordering and limits. A leading `>` restricts the search to actions and
pages, like VS Code.

- Keyboard navigation (`↑`/`↓`, `Enter`, `Ctrl`/`⌘`+`Enter` to open in a new tab, `Esc`).
- Accessible (`combobox`/`listbox`/`option` roles, `aria-activedescendant`).
- Light and dark mode, no Tailwind theme required.
- No runtime dependency beyond Filament and the Livewire it already uses.

## Requirements

- PHP `^8.3`
- Filament `^5.12`
- Livewire `^4.4`

## Installation

```bash
composer require noquierouser/compa
```

Until the package is on Packagist, point Composer to the repository first and require the
development branch:

```bash
composer config repositories.compa vcs https://github.com/noquierouser/compa.git
composer require noquierouser/compa:dev-main
```

A local checkout works the same way with `composer config repositories.compa path ../compa`.

Register the plugin on a panel:

```php
use Noquierouser\Compa\CommandPalettePlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugin(CommandPalettePlugin::make());
}
```

The plugin turns off Filament's own global search and renders the bar in its place
(the `GLOBAL_SEARCH_BEFORE` render hook). That hook is in the top bar, so the palette is not
shown on panels that use `->topbar(false)`. Results follow the panel's SPA mode.

The bar takes the middle of the top bar, so it does not share it with a menu: on panels that
use `->topNavigation()` the plugin switches the navigation to Filament's side menu, fully
collapsible behind the menu button. It starts closed; after that each browser remembers its state.

Records are listed for the resources that Filament can search globally: those with a
`$recordTitleAttribute` or `getGloballySearchableAttributes()`, and a view or edit page or a
`getGlobalSearchResultUrl()`.

## Actions

Actions are the fixed commands at the top of the palette. The URL and the visibility
accept closures, so they are evaluated on every request against the current user.
Every action needs a URL. Pass a closure as the title to translate it, and call
`->openUrlInNewTab()` for links that leave the panel:

```php
use Filament\Support\Icons\Heroicon;
use Noquierouser\Compa\CommandPalettePlugin;
use Noquierouser\Compa\PaletteAction;

CommandPalettePlugin::make()->actions([
    PaletteAction::make('Create order')
        ->icon(Heroicon::OutlinedDocumentPlus)
        ->url(fn (): string => OrderResource::getUrl('create'))
        ->visible(fn (): bool => OrderResource::canCreate()),
]);
```

### Pinned actions

A pinned action is also shown as a button at the end of the top bar, next to the user menu,
and comes first in the palette:

```php
CommandPalettePlugin::make()
    ->pinnedActionsLabel('New')     // text of the button that groups several pinned actions
    ->iconPinnedActions()           // optional: one icon button per action instead
    ->actions([
        PaletteAction::make('New order')
            ->icon(Heroicon::Plus)
            ->url(fn (): string => OrderResource::getUrl('create'))
            ->pinned(),
    ]);
```

A single pinned action is a button with its title; several are grouped in one button with a
menu. On small screens the buttons are hidden, and the pinned actions remain the first rows
of the palette.

## Configuration

```php
CommandPalettePlugin::make()
    ->placeholder('Search customers, orders and pages') // default: the translation
    ->commandPrefix('>')            // prefix that restricts to actions and pages
    ->minLength(2)                  // minimum characters before records are searched
    ->debounce(200)                 // milliseconds to wait after the last keystroke
    ->maxQueryLength(100)           // the query is capped at this length
    ->maxWidth('40rem')             // maximum width of the bar
    ->shortcut('k')                 // letter pressed with Ctrl/Cmd
    ->ignoreShortcutIn(['.CodeMirror', '.fi-fo-rich-editor']) // selectors where the shortcut is left alone
    ->normalizeUsing(fn (string $text): string => mb_strtolower($text)); // replace the default folding
```

### Text normalization

Actions and pages are matched ignoring case and accents, through
`Noquierouser\Compa\Support\SearchText::fold()`. Replace it with `->normalizeUsing(...)`.

Records are not affected: each resource's own global search decides how they match.

## Translations and views

The interface ships in English (`en`) and Spanish (`es`). A regional locale such as `es_CL` uses the
texts of its language. Publish to override:

```bash
php artisan vendor:publish --tag=compa-translations
php artisan vendor:publish --tag=compa-views
```

The CSS lives inside the published view and uses Filament's own CSS variables, so no
Tailwind theme or asset build is required.

## Testing

```bash
composer install
vendor/bin/phpunit
```

## License

MIT. See [LICENSE](LICENSE).
