{{--
    Komut paleti (Ctrl/Cmd+K). Açık/kapalı durum ve klavye gezintisi Alpine bileşenindedir
    (resources/js/panel/modules/search.js); sonuçlar Livewire'dan gelir. Tüm metinler `{{ }}` ile kaçışlanır.
--}}
@php
    use App\Services\Search\Panel\Commands\PaletteEntry;
    use App\Services\Search\Panel\MatchHighlighter;
    use App\Services\Search\Panel\SearchHit;

    $optionIndex = 0;
@endphp

<div x-data="commandPalette" x-on:open-command-palette.window="show()" x-on:livewire:navigating.document="hide()" x-cloak>
    <div x-show="open" x-transition.opacity class="cmdk-backdrop" x-on:click="hide()" aria-hidden="true"></div>

    <div x-show="open" x-transition class="cmdk" role="dialog" aria-modal="true" aria-label="{{ __('search_panel.title') }}" x-trap.noscroll="open" x-on:keydown="onKeydown($event)">
        <div class="cmdk-search">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" class="cmdk-search-icon" />
            <input
                x-ref="input"
                type="text"
                role="combobox"
                autocomplete="off"
                autocapitalize="off"
                spellcheck="false"
                maxlength="{{ \App\Services\Search\Panel\SearchQuery::MAX_LENGTH }}"
                aria-expanded="true"
                aria-controls="cmdk-listbox"
                x-bind:aria-activedescendant="activeId"
                aria-label="{{ __('search_panel.title') }}"
                placeholder="{{ __('search_panel.placeholder') }}"
                wire:model.live.debounce.{{ (int) config('panel.search.debounce_ms') }}ms="query"
            />
            <kbd class="cmdk-kbd" x-on:click="hide()">Esc</kbd>
        </div>

        <div id="cmdk-listbox" role="listbox" aria-label="{{ __('search_panel.results') }}" class="cmdk-list" wire:loading.class="cmdk-loading">
            @foreach (['recent', 'actions', 'navigation', 'settings'] as $name)
                @php($section = $sections[$name])

                @if ($section['error'])
                    <p role="alert" class="cmdk-error">{{ __('search_panel.notices.section_error_in', ['section' => __('search_panel.sections.'.$name), 'message' => __('search_panel.notices.section_error')]) }}</p>
                @elseif ($section['items'] !== [])
                    <div role="group" aria-labelledby="cmdk-group-{{ $name }}" class="cmdk-group">
                        <p id="cmdk-group-{{ $name }}" class="cmdk-group-title">{{ __('search_panel.sections.'.$name) }}</p>

                        @foreach ($section['items'] as $item)
                            @if ($item instanceof SearchHit)
                                <button type="button" id="cmdk-option-{{ $optionIndex++ }}" role="option" aria-selected="false" data-palette-item data-url="{{ $item->url }}" data-type="{{ $item->type->value }}" data-id="{{ $item->publicId }}" wire:key="recent-{{ $item->type->value }}-{{ $item->publicId }}" class="cmdk-item" wire:click="open('{{ $item->type->value }}', '{{ $item->publicId }}')">
                                    <x-filament::icon :icon="$item->type->icon()" class="cmdk-item-icon" />
                                    <span class="cmdk-item-label">{{ $item->title }}</span>
                                    <span class="cmdk-item-hint">{{ __('search_panel.types.'.$item->type->value) }}@if ($item->subtitle) · {{ $item->subtitle }}@endif</span>
                                </button>
                            @elseif ($item instanceof PaletteEntry)
                                @if ($item->url)
                                    <a id="cmdk-option-{{ $optionIndex++ }}" role="option" aria-selected="false" data-palette-item href="{{ $item->url }}" wire:navigate wire:key="{{ $name }}-{{ $item->id }}" class="cmdk-item" x-on:click="hide()">
                                        <x-filament::icon :icon="$item->icon" class="cmdk-item-icon" />
                                        <span class="cmdk-item-label">{{ $item->label }}</span>
                                        @if ($item->group)<span class="cmdk-item-hint">{{ $item->group }}</span>@endif
                                    </a>
                                @else
                                    <button type="button" id="cmdk-option-{{ $optionIndex++ }}" role="option" aria-selected="false" data-palette-item wire:key="{{ $name }}-{{ $item->id }}" class="cmdk-item"
                                        @if ($item->command === 'shortcuts')
                                            x-on:click="hide(); $dispatch('open-modal', { id: 'shortcuts-help' })"
                                        @else
                                            wire:click="runCommand('{{ $item->command }}')" x-on:click="hide()"
                                        @endif
                                    >
                                        <x-filament::icon :icon="$item->icon" class="cmdk-item-icon" />
                                        <span class="cmdk-item-label">{{ $item->label }}</span>
                                    </button>
                                @endif
                            @endif
                        @endforeach
                    </div>
                @endif
            @endforeach

            @php($records = $sections['records'])

            @if ($records['error'])
                <p role="alert" class="cmdk-error">{{ __('search_panel.notices.section_error_in', ['section' => __('search_panel.sections.records'), 'message' => __('search_panel.notices.section_error')]) }}</p>
            @endif

            @if ($records['notice'])
                <p role="status" class="cmdk-notice">{{ $records['notice'] }}</p>
            @endif

            @foreach ($records['items'] as $group)
                <div role="group" aria-labelledby="cmdk-group-{{ $group['type']->value }}" class="cmdk-group">
                    <p id="cmdk-group-{{ $group['type']->value }}" class="cmdk-group-title">{{ __('search_panel.groups.'.$group['type']->value) }}</p>

                    @foreach ($group['hits'] as $hit)
                        <button type="button" id="cmdk-option-{{ $optionIndex++ }}" role="option" aria-selected="false" data-palette-item data-url="{{ $hit->url }}" data-type="{{ $hit->type->value }}" data-id="{{ $hit->publicId }}" wire:key="hit-{{ $hit->type->value }}-{{ $hit->publicId }}" class="cmdk-item" wire:click="open('{{ $hit->type->value }}', '{{ $hit->publicId }}')">
                            <x-filament::icon :icon="$hit->type->icon()" class="cmdk-item-icon" />
                            <span class="cmdk-item-label">{{ MatchHighlighter::highlight($hit->title, $parsed->folded) }}</span>
                            @if ($hit->subtitle)<span class="cmdk-item-hint">{{ MatchHighlighter::highlight($hit->subtitle, $parsed->folded) }}</span>@endif
                        </button>
                    @endforeach
                </div>
            @endforeach

            @if ($isEmpty && $parsed->term !== '')
                <div role="status" class="cmdk-empty">
                    @if ($canSearch)
                        <p class="cmdk-empty-title">{{ __('search_panel.empty.title') }}</p>
                        <p>{{ __('search_panel.empty.hint') }}</p>
                    @else
                        <p>{{ __('search_panel.empty.too_short', ['min' => config('panel.search.min_chars', 2)]) }}</p>
                    @endif
                </div>
            @endif
        </div>

        <div class="cmdk-footer" aria-hidden="true">
            <span><kbd class="cmdk-kbd">&uarr;</kbd> <kbd class="cmdk-kbd">&darr;</kbd> {{ __('search_panel.hints.navigate') }}</span>
            <span><kbd class="cmdk-kbd">Enter</kbd> {{ __('search_panel.hints.open') }}</span>
            <span><kbd class="cmdk-kbd" data-shortcut-key="mod">Ctrl</kbd> + <kbd class="cmdk-kbd">Enter</kbd> {{ __('search_panel.hints.new_tab') }}</span>
            <span><kbd class="cmdk-kbd">&gt;</kbd> {{ __('search_panel.hints.actions') }} <kbd class="cmdk-kbd">/</kbd> {{ __('search_panel.hints.pages') }} <kbd class="cmdk-kbd">@</kbd> {{ __('search_panel.hints.customers') }} <kbd class="cmdk-kbd">#</kbd> {{ __('search_panel.hints.tickets') }} <kbd class="cmdk-kbd">!</kbd> {{ __('search_panel.hints.licenses') }}</span>
        </div>
    </div>
</div>
