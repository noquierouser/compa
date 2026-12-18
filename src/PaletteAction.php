<?php

namespace Noquierouser\Compa;

use BackedEnum;
use Closure;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use LogicException;

/**
 * A fixed command registered on the plugin, like "Create order". The URL and the
 * visibility accept closures because they are evaluated on every request, so they
 * can read the current user's permissions and the resources' URLs.
 */
final class PaletteAction
{
    protected string|BackedEnum|Htmlable|null $icon = Heroicon::OutlinedDocument;

    protected string|Closure|null $url = null;

    protected bool|Closure $visible = true;

    protected bool|Closure $opensInNewTab = false;

    protected bool|Closure $pinned = false;

    public function __construct(
        protected string|Closure $title,
    ) {}

    /**
     * A closure is resolved on every request, when the locale of the user is already set.
     */
    public static function make(string|Closure $title): static
    {
        return new self($title);
    }

    public function icon(string|BackedEnum|Htmlable|null $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function url(string|Closure $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function openUrlInNewTab(bool|Closure $condition = true): static
    {
        $this->opensInNewTab = $condition;

        return $this;
    }

    /**
     * Also shows the action as a button at the end of the top bar, and first in the palette.
     */
    public function pinned(bool|Closure $condition = true): static
    {
        $this->pinned = $condition;

        return $this;
    }

    public function visible(bool|Closure $condition = true): static
    {
        $this->visible = $condition;

        return $this;
    }

    public function hidden(bool|Closure $condition = true): static
    {
        $this->visible = fn (): bool => ! (bool) value($condition);

        return $this;
    }

    public function isVisible(): bool
    {
        return (bool) value($this->visible);
    }

    public function isPinned(): bool
    {
        return (bool) value($this->pinned);
    }

    public function getTitle(): string
    {
        return (string) value($this->title);
    }

    public function getIcon(): string|BackedEnum|Htmlable|null
    {
        return $this->icon;
    }

    public function getUrl(): string
    {
        $url = (string) value($this->url);

        if ($url === '') {
            throw new LogicException("The palette action [{$this->getTitle()}] has no URL. Set one with url().");
        }

        return $url;
    }

    public function toItem(): PaletteItem
    {
        return new PaletteItem($this->getTitle(), $this->getUrl(), $this->getIcon(), opensInNewTab: (bool) value($this->opensInNewTab));
    }
}
