{{--
    Alt bilgi: tek tutarlı ama esnek düzen. Üst alan = marka/açıklama bloğu + otomatik sütunlar; alt şerit = telif, yasal bağlantılar, ek slot.
    Alt sekme çubuğu olan sayfalarda alt boşluk CSS ile çubuk yüksekliği kadar artırılır.

    Props: columns      [ {label, items:[ {label, href, external} ]} ]  bağlantı sütunları (sayı kadar otomatik yerleşir)
           legal        [ {label, href} ]  alt şeritteki yasal bağlantılar (KVKK, gizlilik vb.). `['label' => ..., 'action' => 'consent']`
                        öğesi çerez tercihlerini yeniden açan düğme olur (JS'siz gizli; bkz. consent-banner)
           social       [ {label, href, icon} ]  sosyal bağlantılar; icon Heroicons adıdır (yoksa yalnız metin)
           description  marka bloğundaki kısa açıklama
           copyright    telif metni (marka/yıl dışarıdan gelir; boşsa basılmaz)
           label        sütunlar bölgesinin adı (varsayılan "Alt Bilgi Menüsü")
           variant      default | slim: yalnız alt şerit yoğunluğunda ince alt bilgi (stil rehberi, araç sayfaları)
    Slotlar: brand  marka bloğu (logo/ad) · aside  marka bloğunun altı (iletişim, bülten vb.) · bottom  alt şeridin sağı (dil değiştirici vb.)
--}}
@props([
    'columns' => [],
    'legal' => [],
    'social' => [],
    'description' => null,
    'copyright' => null,
    'label' => null,
    'variant' => 'default',
])

@php
    $columns = collect($columns)->values();
    $legal = collect($legal)->values();
    $social = collect($social)->values();
    $variant = \App\Support\DesignSystem\NavigationStyle::footer()->variant($variant);
    $filled = fn (mixed $slot): bool => $slot !== null && trim((string) $slot) !== '';
    $hasBrandBlock = $filled($brand ?? null) || filled($description) || $filled($aside ?? null) || $social->isNotEmpty();
    // Gösterecek bir şeyi olmayan üst alan basılmaz (boş boşluk ve çift çizgi kalmaz).
    $hasTop = $variant !== 'slim' && ($hasBrandBlock || $columns->isNotEmpty());
@endphp

<footer {{ $attributes->merge(['class' => 'ui-footer', 'data-variant' => $variant]) }}>
    <div class="ui-footer-inner">
        @if ($hasTop)
            <div class="ui-footer-top">
                <div class="ui-footer-brand">
                    @if (isset($brand) && trim((string) $brand) !== '')
                        <div class="ui-footer-logo">{{ $brand }}</div>
                    @endif

                    @if (filled($description))
                        <p class="ui-footer-description">{{ $description }}</p>
                    @endif

                    @if (isset($aside) && trim((string) $aside) !== '')
                        <div class="ui-footer-aside">{{ $aside }}</div>
                    @endif

                    @if ($social->isNotEmpty())
                        <ul class="ui-footer-social" aria-label="{{ __('ds_navigation.social_links') }}">
                            @foreach ($social as $entry)
                                <li>
                                    <x-ui.nav.link :item="$entry" class="ui-footer-social-link press hit-area" :external="true">
                                        <x-ui.nav.icon :name="data_get($entry, 'icon')" />
                                        <span>{{ data_get($entry, 'label') }}</span>
                                    </x-ui.nav.link>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                @if ($columns->isNotEmpty())
                    <nav class="ui-footer-columns" aria-label="{{ $label ?? __('ds_navigation.footer_navigation') }}">
                        @foreach ($columns as $column)
                            {{-- Sütun başlığı belge anahattına girmez (içerik h2'leriyle karışmaz): ad, listeye aria-labelledby ile bağlanır. --}}
                            @php($columnId = 'footer-col-'.substr(md5($label.json_encode($column)), 0, 8))
                            <div class="ui-footer-column">
                                <p class="ui-footer-title" id="{{ $columnId }}">{{ data_get($column, 'label') }}</p>
                                <ul class="ui-footer-list" aria-labelledby="{{ $columnId }}">
                                    @foreach (data_get($column, 'items', []) as $entry)
                                        <li>
                                            <x-ui.nav.link :item="$entry" class="ui-footer-link press">{{ data_get($entry, 'label') }}</x-ui.nav.link>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </nav>
                @endif
            </div>
        @endif

        <div class="ui-footer-bottom">
            @if ($variant === 'slim' && isset($brand) && trim((string) $brand) !== '')
                <div class="ui-footer-logo">{{ $brand }}</div>
            @endif

            @if (filled($copyright))
                <p>{{ $copyright }}</p>
            @endif

            @if ($legal->isNotEmpty())
                <nav aria-label="{{ __('ds_navigation.legal_navigation') }}">
                    <ul class="ui-footer-legal">
                        @foreach ($legal as $entry)
                            @if (data_get($entry, 'action') === 'consent')
                                <li data-consent-item hidden><button type="button" class="ui-footer-link press hit-area" aria-haspopup="dialog" data-consent-open>{{ data_get($entry, 'label') }}</button></li>
                            @else
                                <li><x-ui.nav.link :item="$entry" class="ui-footer-link press hit-area">{{ data_get($entry, 'label') }}</x-ui.nav.link></li>
                            @endif
                        @endforeach
                    </ul>
                </nav>
            @endif

            @if (isset($bottom) && trim((string) $bottom) !== '')
                <div class="ui-footer-extra">{{ $bottom }}</div>
            @endif
        </div>
    </div>
</footer>
