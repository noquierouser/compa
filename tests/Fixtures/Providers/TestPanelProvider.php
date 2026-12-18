<?php

namespace Noquierouser\Compa\Tests\Fixtures\Providers;

use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Noquierouser\Compa\CommandPalettePlugin;
use Noquierouser\Compa\PaletteAction;
use Noquierouser\Compa\Tests\Fixtures\Filament\Resources\AuthorResource;
use Noquierouser\Compa\Tests\Fixtures\Filament\Resources\PostResource;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->resources([
                AuthorResource::class,
                PostResource::class,
            ])
            ->plugin(
                CommandPalettePlugin::make()->actions([
                    PaletteAction::make('Create post')
                        ->icon(Heroicon::OutlinedDocumentPlus)
                        ->url(fn (): string => PostResource::getUrl('index', ['action' => 'create']))
                        ->visible(fn (): bool => PostResource::canCreate()),
                    PaletteAction::make('Create author')
                        ->icon(Heroicon::OutlinedUserPlus)
                        ->url(fn (): string => AuthorResource::getUrl('index', ['action' => 'create']))
                        ->visible(fn (): bool => AuthorResource::canCreate()),
                ]),
            );
    }
}
