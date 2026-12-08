{{--
    Mobil menü (lg altı): <details> açma düğmesi + tam ekran panel. JS'siz açılır/kapanır; panel açıkken sayfa kaydırması CSS ile kilitlenir.
    Alt menüler (küçük menü ve geniş menü grupları) iç içe <details> akordeonudur.

    Props: items  üst çubukla aynı menü verisi (bkz. nav-item) · label  menü bölgesinin adı (varsayılan "Mobil Menü")
    Slot:  panelin altı: giriş/kayıt düğmeleri, dil değiştirici (variant="list") vb.
    Davranış iyileştirmesi: Esc ile kapanır, bağlantıya tıklayınca kapanır, masaüstü genişliğine geçince kapanır; açıkken sayfanın
    kalanı `inert` olur ve Tab odağı marka bağlantısı ile menü arasında döner (`mobileMenu`).
--}}
@props([
    'items' => [],
    'label' => null,
])

@php
    $items = collect($items)->values();
@endphp

<details {{ $attributes->merge(['class' => 'ui-mobile-menu']) }} x-data="mobileMenu">
    <summary class="ui-mobile-menu-toggle press chrome hit-area">
        {{-- Ad sabittir ("Menü"); açık/kapalı durumunu <summary> kendisi bildirir, ad değişirse durum çifte söylenir. --}}
        <span class="ui-sr-only">{{ __('ds_navigation.menu') }}</span>
        <x-ui.icon name="bars-3" size="lg" class="ui-mobile-menu-icon-open" />
        <x-ui.icon name="x-mark" size="lg" class="ui-mobile-menu-icon-close" />
    </summary>

    <div class="ui-mobile-menu-panel">
        <nav aria-label="{{ $label ?? __('ds_navigation.mobile_navigation') }}">
            <ul>
                @foreach ($items as $item)
                    @php
                        $groups = collect(data_get($item, 'groups', []));
                        $children = collect(data_get($item, 'children', []));
                        // Küçük menü tek isimsiz grup sayılır; böylece iki biçim aynı akordeonla basılır.
                        $sections = $groups->isNotEmpty() ? $groups : ($children->isNotEmpty() ? collect([['items' => $children->all()]]) : collect());
                        $links = collect(data_get($item, 'links', []));

                        if ($groups->isNotEmpty() && $links->isEmpty() && filled(data_get($item, 'href'))) {
                            $links = collect([['label' => __('ds_navigation.view_all'), 'href' => data_get($item, 'href')]]);
                        }
                    @endphp

                    <li>
                        @if ($sections->isEmpty())
                            <x-ui.nav.link :item="$item" class="ui-mobile-link press">
                                <x-ui.nav.icon :name="data_get($item, 'icon')" />
                                {{ data_get($item, 'label') }}
                            </x-ui.nav.link>
                        @else
                            <details class="ui-mobile-group" @if (data_get($item, 'active', false)) open @endif>
                                <summary class="ui-mobile-link press">
                                    <x-ui.nav.icon :name="data_get($item, 'icon')" />
                                    {{ data_get($item, 'label') }}
                                    @if (data_get($item, 'active', false))
                                        <span class="ui-sr-only">{{ __('ds_navigation.current_section') }}</span>
                                    @endif
                                    <x-ui.icon name="chevron-down" size="sm" class="ui-mobile-chevron" />
                                </summary>

                                <div class="ui-mobile-sub">
                                    @foreach ($sections as $section)
                                        @if (filled(data_get($section, 'label')))
                                            <p class="ui-mobile-sub-title">{{ data_get($section, 'label') }}</p>
                                        @endif
                                        <ul>
                                            @foreach (data_get($section, 'items', []) as $entry)
                                                <li>
                                                    <x-ui.nav.link :item="$entry" class="ui-mobile-sub-link press">
                                                        <span>{{ data_get($entry, 'label') }}</span>
                                                        @if (filled(data_get($entry, 'description')))
                                                            <span class="ui-mobile-sub-desc">{{ data_get($entry, 'description') }}</span>
                                                        @endif
                                                    </x-ui.nav.link>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endforeach

                                    @foreach ($links as $link)
                                        <x-ui.nav.link :item="$link" class="ui-mobile-sub-all press">
                                            {{ data_get($link, 'label') }}
                                            <x-ui.icon name="arrow-right" size="sm" />
                                        </x-ui.nav.link>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        @if (trim((string) $slot) !== '')
            <div class="ui-mobile-menu-foot">{{ $slot }}</div>
        @endif
    </div>
</details>
