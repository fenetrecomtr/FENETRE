{{--
    Dil önerisi bandı: ana dil kökünde, ziyaretçinin kayıtlı dil tercihi başka bir dilse "bu sayfa o dilde de var" der.
    HİÇBİR ZAMAN yönlendirmez: yalnız bağlantı sunar (arama motorları ve botlar tek adresi görür). Saf iyileştirmedir; JS
    çerezi okuyup eşleşen dilin metnini ilk boyamadan önce gösterir (düzen kaymaz), JS yoksa görünmez. Her dilin metni KENDİ dilindedir.

    Props: items   [ {locale, label, href} ]  önerilebilecek diller (sayfanın gerçekten çevrildiği diller)
           cookie  dil tercihinin saklandığı çerezin adı · default ana dil kodu ("Kapat" bu dili tercih olarak yazar)
           preview true ise önizleme kipi: JS bağlanmaz, çerez okunmaz ve tüm öneriler görünür (yalnız stil rehberi içindir)
    Metinler `ds_navigation.language_suggest.*` anahtarlarından, her öğenin KENDİ dilinde üretilir.
--}}
@props([
    'items' => [],
    'cookie',
    'default',
    'preview' => false,
])

@if (count($items) > 0)
    <div {{ $attributes->merge(['class' => 'ui-lang-suggest']) }} @if ($preview) data-preview @else x-data="languageSuggestion" data-cookie="{{ $cookie }}" data-default="{{ $default }}" hidden @endif>
        @foreach ($items as $item)
            @php($locale = (string) data_get($item, 'locale'))
            <div class="ui-lang-suggest-item" lang="{{ $locale }}" data-locale="{{ $locale }}" role="region" aria-label="{{ data_get($item, 'label') }}" @unless ($preview) hidden @endunless>
                <p class="ui-lang-suggest-text">{{ __('ds_navigation.language_suggest.message', [], $locale) }}</p>
                <x-ui.button size="sm" variant="outline" :href="data_get($item, 'href')" :lang="$locale" :hreflang="$locale" rel="alternate">{{ __('ds_navigation.language_suggest.action', [], $locale) }}</x-ui.button>
                <x-ui.button variant="ghost" size="icon-sm" icon="x-mark" :label="__('ds.close', [], $locale)" data-suggest-dismiss />
            </div>
        @endforeach
    </div>
    @unless ($preview)
        {{-- Bandı ilk boyamadan önce gösteren betik (bkz. LanguageSuggestionBoot): bandın hemen ardında, ertelemesiz çalışır. --}}
        <script src="{{ \App\Site\Rendering\Chrome\LanguageSuggestionBoot::url() }}" data-suggest-boot></script>
    @endunless
@endif
