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

    /**
     * The field already limits what is typed, so a longer text is not kept either.
     */
    public function updatedQuery(): void
    {
        $this->query = mb_substr($this->query, 0, CommandPalettePlugin::get()->getMaxQueryLength());
    }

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
