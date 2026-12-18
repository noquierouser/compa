<?php

namespace Noquierouser\Compa\Tests\Feature;

use Livewire\Livewire;
use LogicException;
use Noquierouser\Compa\CommandPalettePlugin;
use Noquierouser\Compa\Livewire\CommandPalette;
use Noquierouser\Compa\PaletteAction;
use Noquierouser\Compa\Support\SearchText;
use Noquierouser\Compa\Tests\Fixtures\Models\Author;
use Noquierouser\Compa\Tests\TestCase;

class ConfigurationTest extends TestCase
{
    public function test_command_prefix_is_configurable(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()->commandPrefix(':');
        Author::factory()->create(['name' => 'Agatha']);

        // With the new prefix, ": " restricts the search to actions and pages.
        $this->assertSame([], $this->results(': agatha'));

        // And a plain query still reaches the records.
        $this->assertSame(['Authors' => ['Agatha']], $this->results('agatha'));
    }

    public function test_minimum_length_is_configurable(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()->minLength(3);
        Author::factory()->create(['name' => 'Abcd']);

        $this->assertSame([], $this->results('ab'));
        $this->assertSame(['Authors' => ['Abcd']], $this->results('abc'));
    }

    public function test_hidden_actions_are_left_out(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()->actions([
            PaletteAction::make('Visible')->url('/a'),
            PaletteAction::make('Hidden by bool')->url('/b')->visible(false),
            PaletteAction::make('Hidden by closure')->url('/c')->hidden(fn (): bool => true),
        ]);

        $this->assertSame([
            'Actions' => ['Visible'],
            'Go to' => ['Authors', 'Posts'],
        ], $this->results(''));
    }

    public function test_action_url_is_resolved_from_a_closure_on_each_request(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()->actions([
            PaletteAction::make('Go')->url(fn (): string => '/panel/thing'),
        ]);

        $this->assertSame('/panel/thing', $this->paletteGroups()['Actions'][0]->url);
    }

    public function test_default_normalization_folds_accents_of_any_language(): void
    {
        $this->assertSame('aeiou nandu', SearchText::fold('ÁÉÍÓÚ  Ñandú'));
        $this->assertSame('lodz zizek ase celik', SearchText::fold('Łódź Žižek Åse Çelik'));
        $this->assertSame('strasse oeuvre aesir istanbul', SearchText::fold('Straße Œuvre Æsir İstanbul'));
        $this->assertSame('ελλαδα', SearchText::fold('Ελλάδα'));
    }

    public function test_the_normalization_can_be_replaced(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()
            ->normalizeUsing(fn (string $text): string => mb_strtolower($text)) // no accent folding
            ->actions([PaletteAction::make('Café menu')->url('/x')]);

        // The default folding would match "cafe menu"; the replacement keeps the accent.
        $this->assertSame([], $this->results('cafe menu'));
        $this->assertSame(['Actions' => ['Café menu']], $this->results('café menu'));
    }

    public function test_records_are_not_listed_before_typing_even_without_a_minimum(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()->minLength(0);
        Author::factory()->create(['name' => 'Abcd']);

        $this->assertArrayNotHasKey('Authors', $this->results(''));
        $this->assertSame(['Authors' => ['Abcd']], $this->results('b'));
    }

    public function test_the_query_is_capped_at_the_configured_length(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()->maxQueryLength(4);
        Author::factory()->create(['name' => 'Abcd']);

        // "abcdefgh" is cut to "abcd" before searching, so it still matches.
        $this->assertSame(['Authors' => ['Abcd']], $this->results('abcdefgh'));
        $this->assertSame('abcd', Livewire::test(CommandPalette::class)->set('query', 'abcdefgh')->get('query'));
    }

    public function test_prefix_may_have_several_characters(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()->commandPrefix('go')->actions([
            PaletteAction::make('Goose')->url('/a'),
            PaletteAction::make('Reports')->url('/b'),
        ]);

        $this->assertSame(['Actions' => ['Goose']], $this->results('gogoose'));
        $this->assertSame(['Actions' => ['Goose']], $this->results('go oose'));
    }

    public function test_an_action_without_url_is_reported(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('[Broken] has no URL');

        PaletteAction::make('Broken')->toItem();
    }

    public function test_action_title_is_resolved_on_each_request(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()->actions([
            PaletteAction::make(fn (): string => __('compa::palette.aria.search'))->url('/a'),
        ]);

        $this->assertSame(['Search'], $this->results('')['Actions']);

        $this->app->setLocale('es');

        $this->assertSame(['Buscar'], $this->results('')['Acciones']);
    }

    public function test_texts_are_translated(): void
    {
        $this->actingAsUser();
        $this->app->setLocale('es');

        $this->assertSame(['Acciones', 'Ir a'], array_keys($this->results('')));
    }

    public function test_a_regional_locale_uses_the_texts_of_its_language(): void
    {
        $this->actingAsUser();

        foreach (['es_CL', 'es-MX'] as $locale) {
            $this->app->setLocale($locale);

            $this->assertSame(['Acciones', 'Ir a'], array_keys($this->results('')));
            Livewire::test(CommandPalette::class)->assertSee('4 resultados')->assertSee('Buscar…');
        }

        $this->app->setLocale('pt_BR');

        $this->assertSame(['Actions', 'Go to'], array_keys($this->results('')));
    }

    public function test_placeholder_is_configurable(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()->placeholder('Find things');

        Livewire::test(CommandPalette::class)->assertSee('Find things');
    }

    public function test_shortcut_and_layout_options_reach_the_view(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()
            ->shortcut('p')
            ->maxWidth('32rem')
            ->debounce(500)
            ->ignoreShortcutIn(['.my-editor']);

        $html = Livewire::test(CommandPalette::class)->html();

        $this->assertStringContainsString('Ctrl P', $html);
        $this->assertStringContainsString('--compa-max-width: 32rem', $html);
        $this->assertStringContainsString('500', $html);
        $this->assertStringContainsString('.my-editor', $html);
    }
}
