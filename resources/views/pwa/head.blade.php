{{-- Ortak PWA <head> içeriği. Yüzey kapalıysa yalnızca ikon/favicon satırları basılır. --}}
@if (($pwa['config']['surface'] ?? null) === 'site')
@include('pwa.site-head')
@else
<link rel="icon" type="image/png" sizes="32x32" href="{{ $pwa['favicon32'] }}">
<link rel="icon" type="image/png" sizes="16x16" href="{{ $pwa['favicon16'] }}">
<link rel="icon" href="{{ route('pwa.favicon', [], false) }}" sizes="any">
<link rel="apple-touch-icon" href="{{ $pwa['appleTouchIcon'] }}">

@if ($pwa['enabled'])
    <link rel="manifest" href="{{ $pwa['manifestUrl'] }}">
    <meta name="theme-color" content="{{ $pwa['themeColor'] }}" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="{{ $pwa['themeColorDark'] }}" media="(prefers-color-scheme: dark)">
    <meta name="color-scheme" content="light dark">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ $pwa['title'] }}">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="format-detection" content="telephone=no">
    @foreach ($pwa['splash'] as $splash)
        <link rel="apple-touch-startup-image" media="{{ $splash['media'] }}" href="{{ $splash['href'] }}">
    @endforeach

    {{-- İstemci yapılandırması (resources/js/pwa/config.js okur). --}}
    <script type="application/json" id="pwa-config">
{!! json_encode($pwa['config'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    </script>
@endif
@endif
