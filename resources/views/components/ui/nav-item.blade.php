{{--
    Üst çubuk menü öğesi (masaüstü). Veri şekline göre üç biçimden birini basar; JS'siz çalışır (<details>/<summary>).

    Props: item  dizi/nesne:
             label, href, active, external, icon      ortak alanlar
             children  [ {label, href, description, icon, active, external} ]   -> küçük açılır menü
             groups    [ {label (boşsa başlıksız grup), items:[ {label, href, description, image, active, external} ]} ] -> geniş (mega) menü:
                       sütun başına başlık + çizgi + bağlantılar (başlık ve altında açıklama); `image` dolu öğe kart olur (öne çıkan sütun, en sağda)
             links     [ {label, href, icon} ]        -> geniş menünün alt şeridi; boşsa ve href varsa "Tümünü Gör" eklenir
           Hiçbiri yoksa düz bağlantıdır. Metinler dışarıdan gelir; bileşen sabit metin yazmaz.
    Klavye ve hover davranışı `disclosure` (resources/js/ds/navigation.js) ile iyileştirilir; üst öğe `x-data="disclosure"` taşımalıdır.
--}}
@props(['item'])

@php
    $label = (string) data_get($item, 'label', '');
    $href = data_get($item, 'href');
    $active = (bool) data_get($item, 'active', false);
    $groups = collect(data_get($item, 'groups', []))->values();
    $children = collect(data_get($item, 'children', []))->values();
    $links = collect(data_get($item, 'links', []))->values();
    $uid = 'mega-'.substr(md5($label.json_encode($item)), 0, 8);
    $kind = $groups->isNotEmpty() ? 'mega' : ($children->isNotEmpty() ? 'menu' : 'link');

    if ($kind === 'mega' && $links->isEmpty() && filled($href)) {
        $links = collect([['label' => __('ds_navigation.view_all'), 'href' => $href]]);
    }
@endphp

@if ($kind === 'link')
    <x-ui.nav.link :item="$item" {{ $attributes->merge(['class' => 'ui-nav-link press chrome hit-area', 'data-nav-focus' => '']) }}>
        <x-ui.nav.icon :name="data_get($item, 'icon')" size="sm" />
        {{ $label }}
    </x-ui.nav.link>
@else
    <details {{ $attributes->merge(['class' => 'ui-nav-disclosure', 'data-disclosure' => '', 'data-kind' => $kind]) }} @if ($active) data-active @endif>
        <summary class="ui-nav-link press chrome hit-area" data-nav-focus>
            {{ $label }}
            @if ($active)
                <span class="ui-sr-only">{{ __('ds_navigation.current_section') }}</span>
            @endif
            <x-ui.icon name="chevron-down" size="sm" class="ui-nav-chevron" />
        </summary>

        @if ($kind === 'mega')
            @php
                // Görselli öğe taşıyan grup "öne çıkan" sütunudur; yalnız son sütun olabilir (CSS onu biraz geniş çizer).
                $hasImage = fn ($group): bool => collect(data_get($group, 'items', []))->contains(fn ($entry): bool => filled(data_get($entry, 'image')));
                $featured = $hasImage($groups->last());
            @endphp
            <div class="ui-mega">
                <div class="ui-mega-inner">
                    <div class="ui-mega-columns" data-columns="{{ min($groups->count(), 4) }}" @if ($featured) data-featured @endif>
                        @foreach ($groups as $group)
                            {{-- Grup bir landmark (region) değil, adlandırılmış gruptur: bölge gezintisini gürültüyle doldurmaz. --}}
                            <div class="ui-mega-group" @if (filled(data_get($group, 'label'))) role="group" aria-labelledby="{{ $titleId = $uid.'-'.$loop->index }}" @endif>
                                <header class="ui-mega-head">
                                    @if (filled(data_get($group, 'label')))
                                        <p class="ui-mega-title" id="{{ $titleId }}">{{ data_get($group, 'label') }}</p>
                                    @endif
                                </header>
                                <ul class="ui-mega-list">
                                    @foreach (data_get($group, 'items', []) as $entry)
                                        <li>
                                            @if (filled(data_get($entry, 'image')))
                                                <x-ui.nav.link :item="$entry" class="ui-mega-card">
                                                    <span class="ui-mega-card-body">
                                                        <span class="ui-mega-card-title">{{ data_get($entry, 'label') }}</span>
                                                        @if (filled(data_get($entry, 'description')))
                                                            <span class="ui-mega-card-desc">{{ data_get($entry, 'description') }}</span>
                                                        @endif
                                                    </span>
                                                    <span class="ui-mega-card-media"><x-ui.image :src="data_get($entry, 'image')" alt="" class="ui-mega-card-image" /></span>
                                                </x-ui.nav.link>
                                            @else
                                                <x-ui.nav.link :item="$entry" class="ui-mega-link">
                                                    <span class="ui-mega-link-title">{{ data_get($entry, 'label') }}</span>
                                                    @if (filled(data_get($entry, 'description')))
                                                        <span class="ui-mega-link-desc">{{ data_get($entry, 'description') }}</span>
                                                    @endif
                                                </x-ui.nav.link>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>

                    @if ($links->isNotEmpty())
                        <ul class="ui-mega-foot">
                            @foreach ($links as $link)
                                <li>
                                    <x-ui.nav.link :item="$link" class="ui-mega-foot-link press hit-area">
                                        {{ data_get($link, 'label') }}
                                        <x-ui.icon name="arrow-right" size="sm" />
                                    </x-ui.nav.link>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @else
            <ul class="ui-nav-menu">
                @foreach ($children as $entry)
                    <li>
                        <x-ui.nav.link :item="$entry" class="ui-nav-menu-link">
                            <span class="ui-nav-menu-title">{{ data_get($entry, 'label') }}</span>
                            @if (filled(data_get($entry, 'description')))
                                <span class="ui-nav-menu-desc">{{ data_get($entry, 'description') }}</span>
                            @endif
                        </x-ui.nav.link>
                    </li>
                @endforeach
            </ul>
        @endif
    </details>
@endif
