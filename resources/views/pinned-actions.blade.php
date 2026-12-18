@php
    use Filament\Support\Icons\Heroicon;

    /** @var \Noquierouser\Compa\CommandPalettePlugin $plugin */
    $items = $plugin->getPinnedItems();
@endphp

@if ($items !== [])
    {{-- On small screens there is no room for them: they are the first rows of the palette. --}}
    <div class="compa-pinned">
        <style>
            .compa-pinned { display: flex; flex-shrink: 0; align-items: center; gap: .5rem; }
            .compa-pinned .fi-btn { max-width: 14rem; min-width: 0; white-space: nowrap; }
            .compa-pinned-label { min-width: 0; overflow: hidden; text-overflow: ellipsis; }

            /* With less room a long title must not reach the bar. */
            @media (max-width: 80rem) {
                .compa-pinned .fi-btn { max-width: 9rem; }
            }

            @media (max-width: 40rem) {
                .compa-pinned { display: none; }
            }
        </style>

        @if ($plugin->hasIconPinnedActions())
            @foreach ($items as $item)
                <x-filament::icon-button
                    tag="a"
                    :href="$item->url"
                    :target="$item->opensInNewTab ? '_blank' : null"
                    :icon="$item->icon ?? Heroicon::OutlinedDocument"
                    :label="$item->title"
                    :tooltip="$item->title"
                />
            @endforeach
        @elseif (count($items) === 1)
            <x-filament::button
                tag="a"
                size="sm"
                :href="$items[0]->url"
                :title="$items[0]->title"
                :target="$items[0]->opensInNewTab ? '_blank' : null"
                :icon="$items[0]->icon ?? Heroicon::OutlinedDocument"
            >
                <span class="compa-pinned-label">{{ $items[0]->title }}</span>
            </x-filament::button>
        @else
            <x-filament::dropdown placement="bottom-end">
                <x-slot name="trigger">
                    <x-filament::button size="sm" :icon="Heroicon::ChevronDown" icon-position="after">
                        <span class="compa-pinned-label">{{ $plugin->getPinnedActionsLabel() }}</span>
                    </x-filament::button>
                </x-slot>

                <x-filament::dropdown.list>
                    @foreach ($items as $item)
                        <x-filament::dropdown.list.item
                            tag="a"
                            :href="$item->url"
                            :target="$item->opensInNewTab ? '_blank' : null"
                            :icon="$item->icon ?? Heroicon::OutlinedDocument"
                        >
                            {{ $item->title }}
                        </x-filament::dropdown.list.item>
                    @endforeach
                </x-filament::dropdown.list>
            </x-filament::dropdown>
        @endif
    </div>
@endif
