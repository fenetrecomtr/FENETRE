{{--
    Dil değiştirici: bulunulan sayfanın karşılık gelen diline götürür; çevirisi olmayan dilde dilin ana sayfasına (yedek adres) gider ve
    bu açıkça belirtilir. JS'siz çalışır (<details> ya da düz liste); JS yalnız dışarı tıklama/Esc/ok tuşları ve tercih çerezi ekler.

    Props: items     [ {locale, label, href, current, translated, code} ]
                       locale      hreflang/lang değeri (örn. "en", "de")
                       label       dilin KENDİ adı (Deutsch, Nederlands)
                       href        hedef adres: sayfanın o dildeki karşılığı; yoksa dilin ana sayfası (yedek)
                       current     şu anki dil
                       translated  false ise href yedek adrestir (varsayılan true)
                       code        kısa kod; boşsa locale'in büyük harfli hâli
           variant   menu (açılır; üst çubuk) | list (yan yana bağlantılar; mobil menü/alt bilgi)
           remember  doluysa seçilen dil bu adlı çerezde saklanır (sunucu tercihi okuyabilsin diye); marka/çerez adı dışarıdan gelir
           placement bottom (varsayılan) | top: menü paneli aşağı ya da yukarı açılır (alt bilgide top)
           align     end (varsayılan) | start: menü panelinin tetikleyiciye hangi kenardan hizalandığı; tetikleyici sol kenara yakınsa start.
                     Panel görünüm penceresine sığmazsa JS hizayı kendiliğinden çevirir.
           label     list varyantında bölgenin adı (varsayılan "Diller")
    Bağlantılar çevirisi olan dillerde rel="alternate" hreflang taşır; mevcut dil aria-current="true" alır. `lang` yalnız dilin
    kendi adındadır: ekran okuyucu notları arayüz dilinde okunur.
--}}
@props([
    'items' => [],
    'variant' => 'menu',
    'remember' => null,
    'placement' => 'bottom',
    'align' => 'end',
    'label' => null,
])

@php
    $variant = \App\Support\DesignSystem\NavigationStyle::languageSwitcher()->variant($variant);
    $placement = \App\Support\DesignSystem\NavigationStyle::languagePlacement($placement);
    $align = \App\Support\DesignSystem\NavigationStyle::languageAlign($align);
    $languages = collect($items)->map(fn ($item) => [
        'locale' => (string) data_get($item, 'locale'),
        'label' => (string) data_get($item, 'label'),
        'href' => data_get($item, 'href'),
        'current' => (bool) data_get($item, 'current', false),
        'translated' => (bool) data_get($item, 'translated', true),
        'code' => data_get($item, 'code') ?: strtoupper(strtok((string) data_get($item, 'locale'), '-_')),
    ])->values();
    $current = $languages->firstWhere('current', true) ?? $languages->first();
    $hasFallback = $languages->contains(fn ($language) => ! $language['translated']);
@endphp

@if ($languages->count() > 1)
    <div {{ $attributes->merge(['class' => 'ui-lang', 'data-variant' => $variant, 'data-placement' => $placement, 'data-align' => $align]) }} x-data="languageSwitcher" @if (filled($remember)) data-remember="{{ $remember }}" @endif>
        @if ($variant === 'menu')
            <details class="ui-lang-details" data-disclosure>
                <summary class="ui-lang-trigger press chrome hit-area">
                    <x-ui.icon name="globe-alt" size="sm" />
                    <span class="ui-sr-only">{{ __('ds_navigation.language.change_labeled') }}</span>
                    <span class="ui-lang-code">{{ $current['code'] }}</span>
                    <x-ui.icon name="chevron-down" size="sm" class="ui-lang-chevron" />
                </summary>

                <div class="ui-lang-panel">
                    <p class="ui-lang-heading">{{ __('ds_navigation.language.change') }}</p>
                    <ul>
                        @foreach ($languages as $language)
                            <li>
                                <x-ui.nav.link :href="$language['href']" :current="false" class="ui-lang-link press"
                                    :hreflang="$language['locale']"
                                    :data-locale="$language['locale']" :data-current="$language['current'] ? 'true' : 'false'"
                                    :data-fallback="$language['translated'] ? 'false' : 'true'"
                                    :rel="$language['translated'] && ! $language['current'] ? 'alternate' : null"
                                    :aria-current="$language['current'] ? 'true' : null">
                                    <span class="ui-lang-code" aria-hidden="true">{{ $language['code'] }}</span>
                                    <span class="ui-lang-name" lang="{{ $language['locale'] }}">{{ $language['label'] }}</span>
                                    @if ($language['current'])
                                        <x-ui.icon name="check" size="sm" class="ui-lang-check" />
                                    @elseif (! $language['translated'])
                                        <x-ui.icon name="arrow-uturn-left" size="sm" class="ui-lang-fallback" />
                                        <span class="ui-sr-only">{{ __('ds_navigation.language.unavailable') }}</span>
                                    @endif
                                </x-ui.nav.link>
                            </li>
                        @endforeach
                    </ul>
                    @if ($hasFallback)
                        <p class="ui-lang-note">
                            <x-ui.icon name="arrow-uturn-left" size="sm" />
                            {{ __('ds_navigation.language.unavailable') }}
                        </p>
                    @endif
                </div>
            </details>
        @else
            <nav aria-label="{{ $label ?? __('ds_navigation.language.list') }}">
                <ul class="ui-lang-chips">
                    @foreach ($languages as $language)
                        <li>
                            <x-ui.chip :href="$language['href'] ?? '#'" :current="$language['current']"
                                :hreflang="$language['locale']"
                                :data-locale="$language['locale']" :data-current="$language['current'] ? 'true' : 'false'"
                                :data-fallback="$language['translated'] ? 'false' : 'true'"
                                :rel="$language['translated'] && ! $language['current'] ? 'alternate' : null">
                                <span lang="{{ $language['locale'] }}">{{ $language['label'] }}</span>
                                @if (! $language['translated'] && ! $language['current'])
                                    <x-ui.icon name="arrow-uturn-left" size="sm" />
                                    <span class="ui-sr-only">{{ __('ds_navigation.language.unavailable') }}</span>
                                @endif
                            </x-ui.chip>
                        </li>
                    @endforeach
                </ul>
            </nav>
            @if ($hasFallback)
                <p class="ui-lang-note">
                    <x-ui.icon name="arrow-uturn-left" size="sm" />
                    {{ __('ds_navigation.language.unavailable') }}
                </p>
            @endif
        @endif
    </div>
@endif
