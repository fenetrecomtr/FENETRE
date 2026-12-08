{{--
    Masaüstü kenar çubuğu (müşteri paneli): bölümlere ayrılmış dikey menü; alt öğeli satırlar <details> akordeonudur (JS'siz).

    Props: sections  [ {label, items:[ {label, href, icon, active, badge, external, children:[ {label, href, active, badge} ]} ]} ]
                     "label" boş olabilir (başlıksız bölüm)
           label     gezinti bölgesinin (nav) adı (varsayılan "Yan Menü"); kök yalnız yerleşim kapsayıcısıdır, ikinci bir bölge
                     açmaz. Aynı sayfada birden çok kenar çubuğu varsa her birine benzersiz ad verilir.
    Slotlar: header  menünün üstü (hesap/kullanıcı özeti) · footer  menünün altı (çıkış vb.)
    Boyutu ve kaydırması `ui-app-shell` içinde belirlenir; tek başına kullanılırsa kabuk genişliği verilmelidir.
--}}
@props([
    'sections' => [],
    'label' => null,
])

@php
    $sections = collect($sections)->values();
@endphp

<div {{ $attributes->merge(['class' => 'ui-sidebar']) }}>
    @if (isset($header) && trim((string) $header) !== '')
        <div>{{ $header }}</div>
    @endif

    <nav class="ui-sidebar-nav" aria-label="{{ $label ?? __('ds_navigation.sidebar_navigation') }}">
        @foreach ($sections as $section)
            <div>
                @if (filled(data_get($section, 'label')))
                    <p class="ui-sidebar-title">{{ data_get($section, 'label') }}</p>
                @endif
                <ul class="ui-sidebar-list">
                    @foreach (data_get($section, 'items', []) as $item)
                        @php($children = collect(data_get($item, 'children', [])))
                        <li>
                            @if ($children->isEmpty())
                                <x-ui.nav.link :item="$item" class="ui-sidebar-link press">
                                    <x-ui.nav.icon :name="data_get($item, 'icon')" :variant="data_get($item, 'active', false) ? 's' : 'o'" />
                                    <span class="ui-sidebar-text">{{ data_get($item, 'label') }}</span>
                                    @if (filled(data_get($item, 'badge')))
                                        <span class="ui-sidebar-badge">{{ data_get($item, 'badge') }}</span>
                                    @endif
                                </x-ui.nav.link>
                            @else
                                <details class="ui-sidebar-group" @if (data_get($item, 'active', false) || $children->contains(fn ($child) => (bool) data_get($child, 'active', false))) open @endif>
                                    <summary class="ui-sidebar-link press">
                                        <x-ui.nav.icon :name="data_get($item, 'icon')" />
                                        <span class="ui-sidebar-text">{{ data_get($item, 'label') }}</span>
                                        <x-ui.icon name="chevron-down" size="sm" class="ui-sidebar-chevron" />
                                    </summary>
                                    <ul class="ui-sidebar-sub">
                                        @foreach ($children as $child)
                                            <li>
                                                <x-ui.nav.link :item="$child" class="ui-sidebar-sub-link press">
                                                    <span class="ui-sidebar-text">{{ data_get($child, 'label') }}</span>
                                                    @if (filled(data_get($child, 'badge')))
                                                        <span class="ui-sidebar-badge">{{ data_get($child, 'badge') }}</span>
                                                    @endif
                                                </x-ui.nav.link>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    @if (isset($footer) && trim((string) $footer) !== '')
        <div class="ui-sidebar-footer">{{ $footer }}</div>
    @endif
</div>
