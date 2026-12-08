{{--
    Genel site PWA <head> parçası (`pwa.head` yüzeyi site ise bunu içerir): ikonlar, manifest, tarayıcı çubuğu rengi, platform metaları
    ve istemci yapılandırması. Hepsi panelden gelir (tema rengi zinciri: `App\Support\Pwa\SiteThemeColor`); sabit marka/renk yoktur. Site açık temadır: `theme-color` tek
    değerdir ve `color-scheme` etiketini site düzeni (`ds.layouts.app`) kendisi basar. Yüzey kapalıysa yalnız ikon satırları basılır.
--}}
<link rel="icon" type="image/png" sizes="32x32" href="{{ $pwa['favicon32'] }}">
<link rel="icon" type="image/png" sizes="16x16" href="{{ $pwa['favicon16'] }}">
<link rel="icon" href="{{ route('pwa.favicon', [], false) }}" sizes="any">
<link rel="apple-touch-icon" href="{{ $pwa['appleTouchIcon'] }}">

@if ($pwa['enabled'])
    <link rel="manifest" href="{{ $pwa['manifestUrl'] }}">
    {{-- SEO ayarında tema rengi varsa etiketi SEO bloğu zaten bastı (zincirin ilk halkası aynı değerdir): ikinci etiket basılmaz. --}}
    @unless (isset($seo) && filled($seo->themeColor))
        <meta name="theme-color" content="{{ $pwa['themeColor'] }}">
    @endunless
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ $pwa['title'] }}">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="format-detection" content="telephone=no">
    @foreach ($pwa['splash'] as $splash)
        <link rel="apple-touch-startup-image" media="{{ $splash['media'] }}" href="{{ $splash['href'] }}">
    @endforeach

    {{-- İstemci yapılandırması (resources/js/entries/site-pwa.js okur): yalnız kayıt için gerekenler. --}}
    <script type="application/json" id="pwa-config">
{!! json_encode(\Illuminate\Support\Arr::only($pwa['config'], ['enabled', 'surface', 'swUrl', 'scope', 'buildId']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    </script>
    @vite('resources/js/entries/site-pwa.js')
@endif
