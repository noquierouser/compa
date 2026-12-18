<?php

namespace Noquierouser\Compa\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\QueryBuilder\QueryBuilderServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Livewire\Livewire;
use Livewire\LivewireServiceProvider;
use Noquierouser\Compa\CommandPaletteServiceProvider;
use Noquierouser\Compa\Livewire\CommandPalette;
use Noquierouser\Compa\PaletteItem;
use Noquierouser\Compa\Tests\Fixtures\Filament\Resources\AuthorResource;
use Noquierouser\Compa\Tests\Fixtures\Filament\Resources\PostResource;
use Noquierouser\Compa\Tests\Fixtures\Models\User;
use Noquierouser\Compa\Tests\Fixtures\Providers\TestPanelProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        // Static flags leak across tests in the same process, so reset them.
        AuthorResource::$searchable = true;
        PostResource::$searchable = true;
        PostResource::$groupLabel = 'posts';

        Filament::setCurrentPanel('admin');
    }

    protected function getPackageProviders($app): array
    {
        return [
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            LivewireServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            SchemasServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            NotificationsServiceProvider::class,
            QueryBuilderServiceProvider::class,
            FilamentServiceProvider::class,
            CommandPaletteServiceProvider::class,
            TestPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('auth.providers.users.model', User::class);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Fixtures/Database/migrations');
    }

    protected function actingAsUser(): User
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        return $user;
    }

    /**
     * @return array<string, array<int, PaletteItem>> The palette groups for a query.
     */
    protected function paletteGroups(string $query = ''): array
    {
        return Livewire::test(CommandPalette::class)->set('query', $query)->viewData('groups');
    }

    /**
     * @return array<string, array<int, string>> The item titles by group.
     */
    protected function results(string $query): array
    {
        return array_map(
            fn (array $items): array => array_map(fn (PaletteItem $item): string => $item->title, $items),
            $this->paletteGroups($query),
        );
    }
}
