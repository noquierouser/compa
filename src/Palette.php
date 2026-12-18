<?php

namespace Noquierouser\Compa;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\GlobalSearch\GlobalSearchResult;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;

/**
 * What the search bar offers. Records come from the global search of each
 * resource, so only what the user may open is listed. The configuration is
 * read from the panel's CommandPalettePlugin.
 */
class Palette
{
    /**
     * @return array<string, array<int, PaletteItem>> Items by group, without empty groups.
     */
    public function search(string $query): array
    {
        $plugin = CommandPalettePlugin::get();

        $prefix = $plugin->getCommandPrefix();
        $text = trim($query);
        $isCommand = $prefix !== '' && str_starts_with($text, $prefix);

        if ($isCommand) {
            $text = trim(substr($text, strlen($prefix)));
        }

        $groups = [
            [(string) __('compa::palette.groups.actions'), $this->matching($this->actions($plugin), $text, $plugin)],
            [(string) __('compa::palette.groups.pages'), $this->matching($this->pages(), $text, $plugin)],
            ...($isCommand || mb_strlen($text) < $plugin->getMinLength() ? [] : $this->records($text)),
        ];

        // Two resources may share a label, so groups are merged instead of replaced.
        $merged = [];

        foreach ($groups as [$label, $items]) {
            $merged[$label] = [...($merged[$label] ?? []), ...$items];
        }

        return array_filter($merged);
    }

    /**
     * @return array<int, PaletteItem>
     */
    private function actions(CommandPalettePlugin $plugin): array
    {
        return array_values(array_map(
            fn (PaletteAction $action): PaletteItem => $action->toItem(),
            array_filter($plugin->getActions(), fn (PaletteAction $action): bool => $action->isVisible()),
        ));
    }

    /**
     * The same pages as the side menu, including those nested under another one.
     *
     * @return array<int, PaletteItem>
     */
    private function pages(): array
    {
        $pages = [];

        foreach (Filament::getNavigation() as $group) {
            /** @var NavigationGroup $group */
            $pages = [...$pages, ...$this->navigationItems($group->getItems(), array_filter([$this->plainText($group->getLabel())]))];
        }

        return $pages;
    }

    /**
     * A parent item may have no URL of its own: then only its children are listed.
     *
     * @param  iterable<NavigationItem>  $items
     * @param  array<int, string>  $path  Labels of the group and the parent items.
     * @return array<int, PaletteItem>
     */
    private function navigationItems(iterable $items, array $path): array
    {
        $pages = [];

        foreach ($items as $item) {
            if (! $item->isVisible()) {
                continue;
            }

            $label = $this->plainText($item->getLabel());

            if (filled($item->getUrl())) {
                $pages[] = new PaletteItem($label, $item->getUrl(), $item->getIcon(), implode(' · ', $path), $item->shouldOpenUrlInNewTab());
            }

            $pages = [...$pages, ...$this->navigationItems(collect($item->getChildItems()), [...$path, $label])];
        }

        return $pages;
    }

    /**
     * @param  array<int, PaletteItem>  $items
     * @return array<int, PaletteItem>
     */
    private function matching(array $items, string $text, CommandPalettePlugin $plugin): array
    {
        $words = array_filter(explode(' ', $plugin->normalize($text)), fn (string $word): bool => $word !== '');

        return array_values(array_filter($items, function (PaletteItem $item) use ($words, $plugin): bool {
            $title = $plugin->normalize($item->title);

            return collect($words)->every(fn (string $word): bool => str_contains($title, $word));
        }));
    }

    /**
     * @return array<int, array{string, array<int, PaletteItem>}> Label and items of each resource.
     */
    private function records(string $text): array
    {
        return collect(Filament::getResources())
            ->filter(fn (string $resource): bool => $resource::canGloballySearch())
            ->sortBy(fn (string $resource): int => $resource::getGlobalSearchSort() ?? 0)
            ->map(fn (string $resource): array => [
                Str::ucfirst($resource::getPluralModelLabel()),
                $this->recordItems($resource::getGlobalSearchResults($text), $resource::getNavigationIcon()),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  iterable<GlobalSearchResult>  $results
     * @return array<int, PaletteItem>
     */
    private function recordItems(iterable $results, string|BackedEnum|Htmlable|null $icon): array
    {
        $items = [];

        foreach ($results as $result) {
            $details = array_map($this->plainText(...), $result->details);

            $items[] = new PaletteItem($this->plainText($result->title), $result->url, $icon, implode(' · ', $details));
        }

        return $items;
    }

    /**
     * Filament accepts HTML in labels and titles, which the palette shows and searches as text.
     */
    private function plainText(mixed $value): string
    {
        return $value instanceof Htmlable
            ? trim(html_entity_decode(strip_tags($value->toHtml()), ENT_QUOTES | ENT_HTML5))
            : (string) $value;
    }
}
