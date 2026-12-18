@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Facades\FilamentColor;
    use Filament\Support\View\Components\ButtonComponent;
    use Filament\Support\Icons\Heroicon;

    use function Filament\Support\generate_href_html;
    use function Filament\Support\generate_icon_html;

    /** @var \Noquierouser\Compa\CommandPalettePlugin $plugin */
    $prefix = $plugin->getCommandPrefix();
    $position = 0;
    // The selected row uses the shades Filament picks for a primary button, which keep the text readable on any color.
    $shades = ButtonComponent::make()->getColorMap(FilamentColor::getColor('primary') ?? []);
    $shade = fn (string $slot, int $fallback): string => ($value = $shades[$slot] ?? $fallback) === 0 ? '#fff' : "var(--primary-{$value})";
    $count = array_sum(array_map(count(...), $groups));
@endphp

<div
    class="compa"
    style="--compa-max-width: {{ $plugin->getMaxWidth() }}; --compa-selected: {{ $shade('bg', 600) }}; --compa-on-selected: {{ $shade('text', 0) }}; --compa-selected-dark: {{ $shade('dark:bg', 600) }}; --compa-on-selected-dark: {{ $shade('dark:text', 0) }}"
    x-data="compaPalette"
    x-on:keydown.window="shortcut($event)"
    x-on:click.outside="close()"
    x-on:focusout="if (! $el.contains($event.relatedTarget)) close()"
    x-on:livewire:navigated.window="reset()"
>
    <style>
        .compa { position: relative; flex: 1; min-width: 0; max-width: var(--compa-max-width, 40rem); margin-inline: auto .5rem; }
        .compa-field { display: flex; align-items: center; gap: .5rem; height: 2.25rem; padding-inline: .75rem; border: 1px solid var(--gray-300); border-radius: .5rem; background: var(--gray-50); color: var(--gray-500); transition: border-color .1s, background-color .1s; }
        .compa-field:hover { border-color: var(--gray-400); }
        .compa-field:focus-within { border-color: var(--primary-600); background: #fff; box-shadow: 0 0 0 1px var(--primary-600); }
        .compa-input { flex: 1; min-width: 0; border: 0; padding: 0; background: transparent; color: var(--gray-950); font-size: .875rem; outline: none; box-shadow: none; }
        .compa-input::placeholder { color: var(--gray-500); }
        .compa-key { flex-shrink: 0; padding: .0625rem .375rem; border: 1px solid var(--gray-300); border-radius: .25rem; font-size: .6875rem; line-height: 1rem; color: var(--gray-500); }
        .compa-panel { position: absolute; inset-inline: 0; top: calc(100% + .375rem); z-index: 40; overflow: hidden; border: 1px solid var(--gray-200); border-radius: .5rem; background: #fff; box-shadow: 0 12px 32px rgb(0 0 0 / .18); }
        .compa-list { max-height: min(28rem, 70vh); overflow-y: auto; padding: .25rem; transition: opacity .15s; }
        /* Dims the results of an earlier text, but only when the new ones take a while. */
        .compa-stale { opacity: .5; transition-delay: .4s; }
        .compa-group { padding: .5rem .5rem .25rem; font-size: .6875rem; font-weight: 600; color: var(--gray-500); }
        .compa-option { display: flex; align-items: center; gap: .625rem; padding: .4375rem .5rem; border-radius: .375rem; font-size: .875rem; color: var(--gray-950); scroll-margin-block: 2rem; }
        .compa-option svg { flex-shrink: 0; color: var(--gray-500); }
        .compa-option[aria-selected='true'] { background: var(--compa-selected); color: var(--compa-on-selected); }
        .compa-option[aria-selected='true'] :is(svg, .compa-detail) { color: inherit; }
        .compa-title { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .compa-detail { flex-shrink: 1; min-width: 0; margin-inline-start: auto; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .75rem; color: var(--gray-500); }
        .compa-status { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
        .compa-empty { padding: 1rem; font-size: .875rem; color: var(--gray-500); }
        .compa-help { display: flex; flex-wrap: wrap; gap: .25rem 1rem; padding: .5rem .75rem; border-top: 1px solid var(--gray-200); font-size: .75rem; color: var(--gray-500); }
        .dark .compa-field { border-color: rgb(255 255 255 / .15); background: rgb(255 255 255 / .05); color: var(--gray-400); }
        .dark .compa-field:hover { border-color: rgb(255 255 255 / .3); }
        .dark .compa-field:focus-within { border-color: var(--primary-500); background: var(--gray-900); }
        .dark .compa-input, .dark .compa-option { color: #fff; }
        .dark :is(.compa-key, .compa-group, .compa-option svg, .compa-detail, .compa-empty, .compa-help) { color: var(--gray-400); }
        .dark .compa-input::placeholder { color: var(--gray-400); }
        .dark .compa-key { border-color: rgb(255 255 255 / .2); }
        .dark .compa-panel { border-color: rgb(255 255 255 / .15); background: var(--gray-900); }
        .dark .compa-help { border-color: rgb(255 255 255 / .1); }
        .dark .compa-option[aria-selected='true'] { background: var(--compa-selected-dark); color: var(--compa-on-selected-dark); }
        .dark .compa-option[aria-selected='true'] :is(svg, .compa-detail) { color: inherit; }

        /* From this width there is room for the bar in the middle of the window. The script narrows or moves it when its neighbours need the space. */
        @media (min-width: 64rem) {
            .fi-topbar { position: relative; }
            .compa { position: absolute; left: var(--compa-left, 50%); width: var(--compa-width, min(var(--compa-max-width, 40rem), 42vw)); max-width: none; margin: 0; transform: translateX(var(--compa-shift, -50%)); }
        }

        /* The list hangs from the top bar, wherever it is, and takes the width of the window. */
        @media (max-width: 40rem) {
            .fi-topbar { position: relative; }
            .compa { position: static; }
            .compa-key, .compa-help { display: none; }
            /* Smaller text makes mobile browsers zoom the page when the field is focused. */
            .compa-input { font-size: 1rem; }
            .compa-panel { inset-inline: .5rem; top: calc(100% - .25rem); }
        }

        @media (forced-colors: active) {
            .compa-option[aria-selected='true'] { background: Highlight; color: HighlightText; forced-color-adjust: none; }
        }
    </style>

    <div class="compa-field" x-on:click="$refs.input.focus()">
        {{ generate_icon_html(Heroicon::MagnifyingGlass, size: IconSize::Small) }}

        <input
            type="text"
            class="compa-input"
            x-ref="input"
            x-model="text"
            x-on:focus="open()"
            x-on:click="open()"
            x-on:input="changed()"
            x-on:keydown="keydown($event)"
            placeholder="{{ $plugin->getPlaceholder() }}"
            maxlength="{{ $plugin->getMaxQueryLength() }}"
            autocomplete="off"
            spellcheck="false"
            role="combobox"
            aria-label="{{ __('compa::palette.aria.search') }}"
            aria-autocomplete="list"
            aria-controls="compa-list"
            x-bind:aria-expanded="isOpen && active !== null"
            x-bind:aria-activedescendant="isOpen && active !== null ? `compa-option-${active}` : null"
        />

        <kbd class="compa-key" x-text="(isMac ? '⌘ ' : 'Ctrl ') + keyLabel">{{ 'Ctrl ' . mb_strtoupper($plugin->getShortcut()) }}</kbd>
    </div>

    <div class="compa-panel" x-show="isOpen" x-cloak x-on:mousedown.prevent>
        <div
            id="compa-list"
            class="compa-list"
            {{-- A listbox must hold options, so without results it is only a container. --}}
            @if ($count > 0)
                role="listbox"
                aria-label="{{ __('compa::palette.aria.results') }}"
            @endif
            x-bind:class="{ 'compa-stale': isOpen && shown !== text }"
            x-bind:aria-busy="isOpen && shown !== text"
            x-ref="list"
            data-query="{{ $query }}"
        >
            @foreach ($groups as $label => $items)
                <div role="group" aria-labelledby="compa-group-{{ $loop->index }}" wire:key="{{ $label }}">
                    <div class="compa-group" id="compa-group-{{ $loop->index }}">{{ $label }}</div>

                    @foreach ($items as $item)
                        <a
                            {{ generate_href_html($item->url, $item->opensInNewTab) }}
                            id="compa-option-{{ $position }}"
                            class="compa-option"
                            role="option"
                            tabindex="-1"
                            aria-selected="false"
                            data-position="{{ $position++ }}"
                            x-on:mousemove="select(Number($el.dataset.position), false)"
                            x-on:click="close()"
                        >
                            {{ generate_icon_html($item->icon ?? Heroicon::OutlinedDocument, size: IconSize::Small) }}
                            <span class="compa-title">{{ $item->title }}</span>
                            @if (filled($item->detail))
                                <span class="compa-detail">{{ $item->detail }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </div>

        {{-- Outside the listbox, which may only hold options, and announced on every change. --}}
        <p @class(['compa-empty' => $count === 0, 'compa-status' => $count > 0]) role="status" aria-live="polite">
            {{ $count === 0 ? __('compa::palette.empty', ['query' => trim($query)]) : trans_choice('compa::palette.count', $count, ['count' => $count]) }}
        </p>

        <div class="compa-help">
            <span>↑ ↓ {{ __('compa::palette.help.move') }}</span>
            <span>Enter {{ __('compa::palette.help.open') }}</span>
            <span>Esc {{ __('compa::palette.help.close') }}</span>
            @if (filled($prefix))
                <span>{{ $prefix }} {{ __('compa::palette.help.command') }}</span>
            @endif
        </div>
    </div>

    @script
        <script>
            Alpine.data('compaPalette', () => ({
                isOpen: false,
                isMac: /mac/i.test(navigator.platform),
                text: '',
                shown: '',
                active: 0,
                openWhenReady: null,
                timeout: null,
                removeHook: null,
                observer: null,
                shortcutKey: @js($plugin->getShortcut()),
                keyLabel: @js(mb_strtoupper($plugin->getShortcut())),
                ignoreSelectors: @js($plugin->getIgnoreShortcutSelectors()),
                debounce: @js($plugin->getDebounce()),

                init() {
                    this.removeHook = Livewire.hook('morphed', ({ component }) => {
                        if (component.id === this.$wire.$id) this.resultsChanged()
                    })
                    this.$nextTick(() => this.select(0))

                    this.observer = new ResizeObserver(() => this.layout())
                    this.neighbours().forEach((node) => this.observer.observe(node))
                    this.observer.observe(this.$el.closest('.fi-topbar') ?? document.body)
                },

                // Everything else in the top bar, on either side of the bar.
                neighbours() {
                    const topbar = this.$el.closest('.fi-topbar')

                    return topbar
                        ? [...topbar.querySelectorAll(':scope > *, .fi-topbar-end > *')].filter((node) => ! node.contains(this.$el))
                        : []
                },

                // Centered, unless the logo, the menu or the buttons need part of that room.
                layout() {
                    const topbar = this.$el.closest('.fi-topbar')
                    const style = this.$el.style

                    for (const name of ['--compa-left', '--compa-width', '--compa-shift']) style.removeProperty(name)

                    if (! topbar || ! window.matchMedia('(min-width: 64rem)').matches) return

                    const gap = 16
                    const bounds = topbar.getBoundingClientRect()
                    const natural = this.$el.getBoundingClientRect()
                    const middle = bounds.left + bounds.width / 2
                    let start = bounds.left + gap
                    let end = bounds.right - gap

                    for (const node of this.neighbours()) {
                        const box = node.getBoundingClientRect()

                        if (! box.width || ! box.height) continue

                        if ((box.left + box.right) / 2 < middle) start = Math.max(start, box.right + gap)
                        else end = Math.min(end, box.left - gap)
                    }

                    const width = Math.max(Math.min(natural.width, end - start), 0)
                    const left = Math.min(Math.max(natural.left, start), end - width)

                    if (Math.abs(width - natural.width) < 1 && Math.abs(left - natural.left) < 1) return

                    style.setProperty('--compa-left', `${left - bounds.left}px`)
                    style.setProperty('--compa-width', `${width}px`)
                    style.setProperty('--compa-shift', '0')
                },

                destroy() {
                    clearTimeout(this.timeout)
                    this.removeHook?.()
                    this.observer?.disconnect()
                },

                shortcut(event) {
                    // The text editors already use it to insert a link.
                    // An open modal keeps the focus inside it, so the bar could not be used anyway.
                    if (document.querySelector('.fi-modal-open')) return
                    if (typeof event.key !== 'string' || event.defaultPrevented || (this.ignoreSelectors && event.target.closest?.(this.ignoreSelectors))) return
                    if (! this.isShortcutKey(event) || ! (event.ctrlKey || event.metaKey) || event.altKey || event.shiftKey) return

                    event.preventDefault()
                    this.$refs.input.focus()
                    this.$refs.input.select()
                    this.open()
                },

                // On layouts without Latin letters the key is matched by its position.
                isShortcutKey(event) {
                    return /^[a-z]$/i.test(event.key) || ! /^[a-z]$/.test(this.shortcutKey)
                        ? event.key.toLowerCase() === this.shortcutKey
                        : event.code === 'Key' + this.shortcutKey.toUpperCase()
                },

                open() {
                    if (this.isOpen) return

                    this.isOpen = true
                    this.select(0)
                },

                close() {
                    this.isOpen = false
                    this.openWhenReady = null
                },

                // Livewire also announces the first load, when the bar may already be in use.
                reset() {
                    if (document.activeElement === this.$refs.input) return

                    if (this.text !== '') {
                        this.text = ''
                        this.changed()
                    }

                    this.close()
                },

                changed() {
                    this.isOpen = true
                    this.openWhenReady = null
                    clearTimeout(this.timeout)
                    this.timeout = setTimeout(() => this.search(), this.debounce)
                },

                search() {
                    clearTimeout(this.timeout)
                    this.$wire.$set('query', this.text)
                },

                isUpToDate() {
                    return this.$refs.list.dataset.query === this.text
                },

                resultsChanged() {
                    this.shown = this.$refs.list.dataset.query
                    this.select(0)

                    if (this.openWhenReady && this.isUpToDate()) this.follow(this.openWhenReady.newTab)
                },

                options() {
                    return [...this.$refs.list.querySelectorAll('[role=option]')]
                },

                select(position, scroll = true) {
                    const options = this.options()

                    this.active = options.length ? (position + options.length) % options.length : null
                    options.forEach((option, index) => option.setAttribute('aria-selected', index === this.active))

                    if (scroll && this.active !== null) options[this.active].scrollIntoView({ block: 'nearest' })
                },

                // Enter may be pressed before the results of the last key arrive.
                follow(newTab) {
                    if (! this.isUpToDate()) {
                        this.openWhenReady = { newTab }
                        this.search()

                        return
                    }

                    const option = this.options()[this.active]

                    this.openWhenReady = null
                    if (! option) return

                    this.close()

                    if (newTab || option.target === '_blank') {
                        window.open(option.href, '_blank', 'noopener')
                    } else if (option.getAttributeNames().some((name) => name.startsWith('wire:navigate'))) {
                        // The bar outlives the navigation, so it must not keep the focus or the text.
                        this.$refs.input.blur()
                        Livewire.navigate(option.href)
                    } else {
                        window.location.assign(option.href)
                    }
                },

                keydown(event) {
                    if (event.isComposing || typeof event.key !== 'string') return

                    if (event.key === 'Escape') {
                        event.preventDefault()
                        this.isOpen ? this.close() : this.$refs.input.blur()
                    } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                        event.preventDefault()
                        this.isOpen ? this.select(this.active + (event.key === 'ArrowDown' ? 1 : -1)) : this.open()
                    } else if (event.key === 'Enter' && this.isOpen) {
                        event.preventDefault()
                        this.follow(event.ctrlKey || event.metaKey)
                    }
                },
            }))
        </script>
    @endscript
</div>
