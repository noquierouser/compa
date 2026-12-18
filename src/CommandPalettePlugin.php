<?php

namespace Noquierouser\Compa;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Noquierouser\Compa\Livewire\CommandPalette;
use Noquierouser\Compa\Support\SearchText;
use Noquierouser\Compa\Support\Text;

/**
 * Registers the command palette on a Filament panel:
 *
 *     ->plugin(CommandPalettePlugin::make()->actions([...]))
 *
 * In register() it turns off Filament's own global search and renders the
 * Livewire search bar in its place.
 */
class CommandPalettePlugin implements Plugin
{
    public const string ID = 'compa';

    /**
     * @var array<int, PaletteAction>
     */
    protected array $actions = [];

    protected string|Closure|null $placeholder = null;

    protected string $commandPrefix = '>';

    protected int $minLength = 2;

    protected int $debounce = 200;

    protected int $maxQueryLength = 100;

    protected string $maxWidth = '40rem';

    protected string $shortcut = 'k';

    /**
     * @var array<int, string>
     */
    protected array $ignoreShortcutIn = ['.CodeMirror', '.fi-fo-rich-editor'];

    protected ?Closure $normalizer = null;

    protected string|Closure|null $pinnedActionsLabel = null;

    protected bool $hasIconPinnedActions = false;

    protected bool $hasCollapsedTopNavigation = false;

    public function getId(): string
    {
        return self::ID;
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = Filament::getCurrentPanel()->getPlugin(self::ID);

        return $plugin;
    }

    public function register(Panel $panel): void
    {
        $panel
            ->globalSearch(false)
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn (): string => Filament::auth()->check()
                    ? Blade::render('@livewire(\\'.CommandPalette::class.'::class)').view('compa::pinned-actions', ['plugin' => $this])->render()
                    : '',
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => $this->hasCollapsedTopNavigation
                    ? view('compa::collapsed-menu', ['panel' => $panel->getId()])->render()
                    : '',
            );
    }

    public function boot(Panel $panel): void
    {
        // The bar takes the middle of the top bar, so a top navigation moves behind the menu button.
        if ($panel->hasTopNavigation()) {
            $panel->topNavigation(false)->sidebarFullyCollapsibleOnDesktop();

            $this->hasCollapsedTopNavigation = true;
        }
    }

    /**
     * @param  array<int, PaletteAction>  $actions
     */
    public function actions(array $actions): static
    {
        $this->actions = $actions;

        return $this;
    }

    public function placeholder(string|Closure|null $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function commandPrefix(string $prefix): static
    {
        $this->commandPrefix = $prefix;

        return $this;
    }

    public function minLength(int $length): static
    {
        $this->minLength = $length;

        return $this;
    }

    public function debounce(int $milliseconds): static
    {
        $this->debounce = $milliseconds;

        return $this;
    }

    public function maxQueryLength(int $length): static
    {
        $this->maxQueryLength = $length;

        return $this;
    }

    public function maxWidth(string $width): static
    {
        $this->maxWidth = $width;

        return $this;
    }

    /**
     * The letter pressed together with Ctrl or Cmd to focus the bar. Defaults to "k".
     */
    public function shortcut(string $key): static
    {
        $this->shortcut = mb_strtolower($key);

        return $this;
    }

    /**
     * CSS selectors where Ctrl/Cmd+K is left to the element (such as rich text editors).
     *
     * @param  array<int, string>  $selectors
     */
    public function ignoreShortcutIn(array $selectors): static
    {
        $this->ignoreShortcutIn = $selectors;

        return $this;
    }

    /**
     * The text of the button that groups the pinned actions when there are several.
     */
    public function pinnedActionsLabel(string|Closure|null $label): static
    {
        $this->pinnedActionsLabel = $label;

        return $this;
    }

    /**
     * Shows every pinned action as a button with only its icon, instead of text or a menu.
     */
    public function iconPinnedActions(bool $condition = true): static
    {
        $this->hasIconPinnedActions = $condition;

        return $this;
    }

    public function normalizeUsing(Closure $callback): static
    {
        $this->normalizer = $callback;

        return $this;
    }

    /**
     * @return array<int, PaletteAction>
     */
    public function getActions(): array
    {
        return $this->actions;
    }

    /**
     * The actions the current user may run, with the pinned ones first.
     *
     * @return array<int, PaletteAction>
     */
    public function getVisibleActions(): array
    {
        $actions = array_filter($this->actions, fn (PaletteAction $action): bool => $action->isVisible());

        return [
            ...array_filter($actions, fn (PaletteAction $action): bool => $action->isPinned()),
            ...array_filter($actions, fn (PaletteAction $action): bool => ! $action->isPinned()),
        ];
    }

    /**
     * @return array<int, PaletteItem>
     */
    public function getPinnedItems(): array
    {
        return array_values(array_map(
            fn (PaletteAction $action): PaletteItem => $action->toItem(),
            array_filter($this->getVisibleActions(), fn (PaletteAction $action): bool => $action->isPinned()),
        ));
    }

    public function getPinnedActionsLabel(): string
    {
        return (string) (value($this->pinnedActionsLabel) ?? Text::get('groups.actions'));
    }

    public function hasIconPinnedActions(): bool
    {
        return $this->hasIconPinnedActions;
    }

    public function getPlaceholder(): string
    {
        return (string) (value($this->placeholder) ?? Text::get('placeholder'));
    }

    public function getCommandPrefix(): string
    {
        return $this->commandPrefix;
    }

    public function getMinLength(): int
    {
        return $this->minLength;
    }

    public function getDebounce(): int
    {
        return $this->debounce;
    }

    public function getMaxQueryLength(): int
    {
        return $this->maxQueryLength;
    }

    public function getMaxWidth(): string
    {
        return $this->maxWidth;
    }

    public function getShortcut(): string
    {
        return $this->shortcut;
    }

    public function getIgnoreShortcutSelectors(): string
    {
        return implode(', ', $this->ignoreShortcutIn);
    }

    public function normalize(string $text): string
    {
        return $this->normalizer !== null
            ? (string) ($this->normalizer)($text)
            : SearchText::fold($text);
    }
}
