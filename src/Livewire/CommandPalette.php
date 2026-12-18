<?php

namespace Noquierouser\Compa\Livewire;

use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Noquierouser\Compa\CommandPalettePlugin;
use Noquierouser\Compa\Palette;

/**
 * Search bar in the middle of the top bar, like the one in VS Code.
 */
class CommandPalette extends Component
{
    public string $query = '';

    public function render(Palette $palette): View
    {
        abort_unless(Filament::auth()->check(), 403);

        $plugin = CommandPalettePlugin::get();

        return view('compa::command-palette', [
            'plugin' => $plugin,
            'groups' => $palette->search(mb_substr($this->query, 0, $plugin->getMaxQueryLength())),
        ]);
    }
}
