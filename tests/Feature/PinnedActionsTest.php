<?php

namespace Noquierouser\Compa\Tests\Feature;

use Noquierouser\Compa\CommandPalettePlugin;
use Noquierouser\Compa\PaletteAction;
use Noquierouser\Compa\Tests\TestCase;

class PinnedActionsTest extends TestCase
{
    /**
     * @return string The top bar buttons, without the palette.
     */
    private function pinnedHtml(): string
    {
        $html = $this->get('/admin/authors')->assertOk()->getContent();

        return preg_match('#<div class="compa-pinned">.*?</style>(.*?)<div[^>]+fi-user-menu#s', $html, $matches) ? $matches[1] : '';
    }

    public function test_nothing_is_added_without_pinned_actions(): void
    {
        $this->actingAsUser();

        $this->get('/admin/authors')->assertOk()->assertDontSee('compa-pinned');
    }

    public function test_a_single_pinned_action_is_a_button_with_its_title(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()->actions([
            PaletteAction::make('Plain')->url('/plain'),
            PaletteAction::make('New order')->url('/orders/create')->pinned(),
        ]);

        $html = $this->pinnedHtml();

        $this->assertStringContainsString('href="/orders/create"', $html);
        $this->assertStringContainsString('New order', $html);
        $this->assertStringNotContainsString('Plain', $html);
        $this->assertStringNotContainsString('fi-dropdown', $html);
    }

    public function test_several_pinned_actions_are_grouped_in_a_menu(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()->pinnedActionsLabel('New')->actions([
            PaletteAction::make('New order')->url('/orders/create')->pinned(),
            PaletteAction::make('New customer')->url('/customers/create')->pinned(),
            PaletteAction::make('Secret')->url('/secret')->pinned()->hidden(),
        ]);

        $html = $this->pinnedHtml();

        $this->assertStringContainsString('fi-dropdown', $html);
        $this->assertMatchesRegularExpression('#<span class="compa-pinned-label">New</span>#', $html);
        $this->assertStringContainsString('href="/orders/create"', $html);
        $this->assertStringContainsString('href="/customers/create"', $html);
        $this->assertStringNotContainsString('Secret', $html);
    }

    public function test_pinned_actions_may_be_shown_as_icons(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()->iconPinnedActions()->actions([
            PaletteAction::make('New order')->url('/orders/create')->pinned(),
            PaletteAction::make('New customer')->url('/customers/create')->pinned(),
        ]);

        $html = $this->pinnedHtml();

        $this->assertSame(2, substr_count($html, 'fi-icon-btn'));
        $this->assertStringNotContainsString('fi-dropdown', $html);
        $this->assertStringContainsString('New customer', $html);
    }

    public function test_pinned_actions_come_first_in_the_palette(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()->actions([
            PaletteAction::make('First')->url('/a'),
            PaletteAction::make('Pinned')->url('/b')->pinned(),
            PaletteAction::make('Last')->url('/c'),
        ]);

        $this->assertSame(['Pinned', 'First', 'Last'], $this->results('')['Actions']);
    }
}
