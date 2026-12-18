<?php

namespace Noquierouser\Compa\Tests\Feature;

use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Filament\Support\Facades\FilamentView;
use Illuminate\Support\HtmlString;
use Livewire\Livewire;
use Noquierouser\Compa\CommandPalettePlugin;
use Noquierouser\Compa\Livewire\CommandPalette;
use Noquierouser\Compa\PaletteAction;
use Noquierouser\Compa\PaletteItem;
use Noquierouser\Compa\Tests\Fixtures\Filament\Resources\PostResource;
use Noquierouser\Compa\Tests\Fixtures\Models\Author;
use Noquierouser\Compa\Tests\Fixtures\Models\Post;
use Noquierouser\Compa\Tests\TestCase;

class NavigationTest extends TestCase
{
    private function addNavigation(NavigationItem ...$items): void
    {
        $this->actingAsUser();
        Filament::getCurrentPanel()->navigationItems($items);
    }

    public function test_nested_pages_are_listed_even_if_their_parent_has_no_url(): void
    {
        $this->addNavigation(
            NavigationItem::make('Settings')->group('System')->icon('heroicon-o-cog')->childItems([
                NavigationItem::make('Billing')->url('/billing'),
                NavigationItem::make('Secret')->url('/secret')->hidden(),
            ]),
        );

        $this->assertSame([], $this->results('settings'));
        $this->assertSame([], $this->results('secret'));
        $this->assertEquals(
            ['Go to' => [new PaletteItem('Billing', '/billing', null, 'System · Settings', false)]],
            $this->paletteGroups('billing'),
        );
    }

    public function test_a_parent_with_url_is_listed_with_its_children(): void
    {
        $this->addNavigation(
            NavigationItem::make('Shop')->icon('heroicon-o-cog')->url('/shop')->childItems([
                NavigationItem::make('Shop orders')->url('/shop/orders'),
            ]),
        );

        $this->assertSame(['Go to' => ['Shop', 'Shop orders']], $this->results('shop'));
    }

    public function test_html_labels_and_icons_are_supported(): void
    {
        $this->addNavigation(
            NavigationItem::make('html')
                ->label(new HtmlString('<b>Q&amp;A</b>'))
                ->icon(new HtmlString('<svg data-custom></svg>'))
                ->url('/faq'),
        );

        $this->assertSame(['Go to' => ['Q&A']], $this->results('q&a'));
        $this->assertStringContainsString('<svg data-custom></svg>', Livewire::test(CommandPalette::class)->html());
    }

    public function test_links_open_in_a_new_tab_when_asked(): void
    {
        $this->addNavigation(NavigationItem::make('Docs')->url('https://example.com/docs')->openUrlInNewTab());
        CommandPalettePlugin::get()->actions([
            PaletteAction::make('Help')->url('https://example.com/help')->openUrlInNewTab(),
            PaletteAction::make('Here')->url('/here'),
        ]);

        $html = Livewire::test(CommandPalette::class)->html();

        $this->assertMatchesRegularExpression('#href="https://example.com/docs" target="_blank"#', $html);
        $this->assertMatchesRegularExpression('#href="https://example.com/help" target="_blank"#', $html);
        $this->assertMatchesRegularExpression('#href="/here"\s+id=#', $html);
    }

    public function test_a_top_navigation_moves_behind_the_menu_button(): void
    {
        $this->actingAsUser();
        Filament::getCurrentPanel()->topNavigation();

        $this->get('/admin/authors')
            ->assertOk()
            ->assertDontSee('fi-body-has-top-navigation')
            ->assertSee('fi-body-has-sidebar-fully-collapsible-on-desktop')
            ->assertSee('compa:menu-closed:admin');
    }

    public function test_the_menu_state_is_left_alone_without_a_top_navigation(): void
    {
        $this->actingAsUser();

        $this->get('/admin/authors')->assertOk()->assertDontSee('compa:menu-closed');
    }

    public function test_results_follow_the_spa_mode_of_the_panel(): void
    {
        $this->actingAsUser();
        FilamentView::spa();

        $this->assertMatchesRegularExpression('#href="[^"]+/admin/authors" wire:navigate#', Livewire::test(CommandPalette::class)->html());
    }

    public function test_the_number_of_results_is_announced_outside_the_list(): void
    {
        $this->actingAsUser();

        Livewire::test(CommandPalette::class)
            ->assertSeeHtml('role="status"')
            ->assertSee('4 results')
            ->set('query', 'nothing here')
            ->assertSee('No results for')
            ->assertDontSeeHtml('<p class="compa-empty">');
    }

    public function test_resources_with_the_same_label_do_not_replace_each_other(): void
    {
        $this->actingAsUser();
        PostResource::$groupLabel = 'authors';
        Post::factory()->for(Author::factory()->state(['name' => 'Agatha']))->create(['number' => 7]);

        $this->assertSame(['Authors' => ['Agatha', 'Post 7 · Agatha']], $this->results('agatha'));
    }

    public function test_zero_is_searched_like_any_other_text(): void
    {
        $this->actingAsUser();
        CommandPalettePlugin::get()->actions([
            PaletteAction::make('Form 10')->url('/a'),
            PaletteAction::make('Form 11')->url('/b'),
        ]);

        $this->assertSame(['Actions' => ['Form 10']], $this->results('0'));
    }
}
