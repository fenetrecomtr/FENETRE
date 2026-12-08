{{--
    Mobil alt sekme çubuğu (lg altı): en çok 5 hücre; fazlası "Daha Fazla" sayfasında toplanır. Güvenli alanı (ana ekran çubuğu) korur.

    Props: items       [ {label, href, icon, active, current, badge, external} ]  (icon: Heroicons adı; etkin sekmede dolu sürüm gösterilir)
                       active   sekme etkin bölümü gösterir (görünüm)
                       current  adres bulunulan sayfanın kendisidir (aria-current="page"); verilmezse `active` ile aynıdır
           more        her zaman "Daha Fazla" sayfasına giden ek öğeler (aynı şekil)
           maxVisible  çubukta görünen hücre sayısı üst sınırı (varsayılan 5, "Daha Fazla" hücresi dahil)
           label       bölgenin adı (varsayılan "Alt Menü")
           moreLabel   "Daha Fazla" hücresinin kısa etiketi (varsayılan ortak "Daha Fazla" metni)
    Hücreler eşit paylaşır ama sözcükten dar olmaz; kısa adlar tek satırda kalır, sığmayan şerit kendi içinde kayar.
    Rozet etiketten SONRA basılır ve birimiyle okunur; öğe `badgeLabel` vermezse ortak birim kullanılır.
    "Daha Fazla" <details> sayfasıdır: JS'siz açılır, `disclosure` ile dışarı tıklama/Esc/ok tuşları iyileştirilir.
--}}
@props([
    'items' => [],
    'more' => [],
    'maxVisible' => 5,
    'label' => null,
    'moreLabel' => null,
])

@php
    $items = collect($items)->values();
    $extra = collect($more)->values();
    $maxVisible = max(2, min((int) $maxVisible, 5));

    // Sığmayan öğeler "Daha Fazla" sayfasına taşınır; sayfa gerekiyorsa son hücre onun için ayrılır.
    $hasMore = $extra->isNotEmpty() || $items->count() > $maxVisible;
    $visible = $hasMore ? $items->take($maxVisible - 1) : $items;
    $overflow = $hasMore ? $items->slice($maxVisible - 1)->values()->concat($extra) : collect();
    $overflowActive = $overflow->contains(fn ($entry) => (bool) data_get($entry, 'active', false));
    // Rozetin görünmez birimi: öğenin verdiği ad, yoksa sayıya göre çekimlenen ortak ad.
    $badgeUnit = fn ($entry): string => (string) (data_get($entry, 'badgeLabel') ?? trans_choice('ds_navigation.badge_unit', (int) data_get($entry, 'badge')));
    $isActive = fn ($entry): bool => (bool) data_get($entry, 'active', false);
    $isCurrent = fn ($entry): bool => (bool) data_get($entry, 'current', $isActive($entry));
    // Bu uzunluğa kadar ad tek satırlık tek parçadır; daha uzunu sözcük arasından sarar.
    $singleLine = fn (string $text): bool => mb_strlen($text) <= 12;
    $moreText = (string) ($moreLabel ?? __('ds.more'));
@endphp

<nav {{ $attributes->merge(['class' => 'ui-tabbar chrome']) }} aria-label="{{ $label ?? __('ds_navigation.tab_navigation') }}" x-data="disclosure">
    <ul class="ui-tabbar-list">
        @foreach ($visible as $item)
            @php($active = $isActive($item))
            <li class="ui-tabbar-cell">
                <x-ui.nav.link :item="$item" :current="$isCurrent($item)" class="ui-tabbar-item press" :data-active="$active ? 'true' : null">
                    <span class="ui-tabbar-icon">
                        <x-ui.nav.icon :name="data_get($item, 'icon')" :variant="$active ? 's' : 'o'" size="lg" />
                    </span>
                    <span class="ui-tabbar-label" @if ($singleLine((string) data_get($item, 'label'))) data-nowrap @endif>{{ data_get($item, 'label') }}</span>
                    @if ($active && ! $isCurrent($item))
                        <span class="ui-sr-only">{{ __('ds_navigation.current_section') }}</span>
                    @endif
                    @if (filled(data_get($item, 'badge')))
                        <span class="ui-tabbar-badge">{{ data_get($item, 'badge') }} <span class="ui-sr-only">{{ $badgeUnit($item) }}</span></span>
                    @endif
                </x-ui.nav.link>
            </li>
        @endforeach

        @if ($hasMore)
            <li class="ui-tabbar-cell">
                <details class="ui-tabbar-more" data-disclosure @if ($overflowActive) data-active @endif>
                    <summary class="ui-tabbar-item press">
                        <span class="ui-tabbar-icon"><x-ui.icon name="ellipsis-horizontal" size="lg" /></span>
                        <span class="ui-tabbar-label" @if ($singleLine($moreText)) data-nowrap @endif>{{ $moreText }}</span>
                        @if ($overflowActive)
                            <span class="ui-sr-only">{{ __('ds_navigation.current_section') }}</span>
                        @endif
                    </summary>
                    <ul class="ui-tabbar-sheet">
                        @foreach ($overflow as $item)
                            <li>
                                <x-ui.nav.link :item="$item" :current="$isCurrent($item)" class="ui-tabbar-sheet-link press" :data-active="$isActive($item) ? 'true' : null">
                                    <x-ui.nav.icon :name="data_get($item, 'icon')" />
                                    <span>{{ data_get($item, 'label') }}</span>
                                    @if ($isActive($item) && ! $isCurrent($item))
                                        <span class="ui-sr-only">{{ __('ds_navigation.current_section') }}</span>
                                    @endif
                                    @if (filled(data_get($item, 'badge')))
                                        <span class="ui-tabbar-badge" data-inline>{{ data_get($item, 'badge') }} <span class="ui-sr-only">{{ $badgeUnit($item) }}</span></span>
                                    @endif
                                </x-ui.nav.link>
                            </li>
                        @endforeach
                    </ul>
                </details>
            </li>
        @endif
    </ul>
</nav>
