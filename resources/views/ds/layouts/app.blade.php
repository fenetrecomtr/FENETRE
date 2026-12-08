{{--
    Genel site temel düzeni (tasarım sistemi). Kullanım: @extends('ds.layouts.app')

    Bölümler (hepsi isteğe bağlı):
        @section('header')   Üst çubuk/menü (<header> öğesini bölümün kendisi sağlar)
        @section('content')  Sayfa içeriği: <main id="main"> içine basılır
        @section('footer')   Alt bilgi (<footer> öğesini bölümün kendisi sağlar)
        @section('tabbar')   Telefon alt sekme çubuğu (sabit konumlu <nav>)
        @push('head') / @push('scripts')  Sayfaya özel <head> satırları ve betikler

    Değişkenler (hepsi isteğe bağlı; marka/SEO verisi sabit yazılmaz, dışarıdan gelir):
        $seo           Çözülmüş SEO nesnesi: verilirse tüm SEO etiketlerini seo.head üretir
        $pwa           PWA <head> verisi: verilirse pwa.head (manifest, ikonlar, tema rengi) eklenir
        $title         <title> metni ($seo yoksa); @section('title') da kullanılabilir
        $description   meta description ($seo yoksa)
        $robots        meta robots değeri ($seo yoksa)
        $themeColor    tarayıcı çubuğu rengi ($pwa yoksa); varsayılan --color-background ile aynıdır
        $bodyClass     <body> için ek sınıflar
        $frame         sayfa çerçevesi (ana içerik + alt bilgi boyunca iki yanda dikey ray çizgileri, lg ve üstü); varsayılan açık,
                       tam ekran yüzeylerde (giriş ekranı) `false` verilir
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    {{-- interactive-widget=resizes-content: ekran klavyesi açılınca yerleşim görünümü küçülür; alt çekmece ve pencere eylemleri klavyenin altında kalmaz.
         Anahtarı Chromium ve Firefox tanır; WebKit (Safari ve iOS'taki tüm tarayıcılar) tanımaz ve her sayfada konsola hata yazar, bu yüzden oraya eklenmez. --}}
    @php
        $userAgent = (string) request()->userAgent();
        $knowsInteractiveWidget = preg_match('/(Chrome|Chromium|Edg|OPR|Firefox)\//', $userAgent) === 1
            && preg_match('/iPhone|iPad|iPod/', $userAgent) !== 1;
    @endphp
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover{{ $knowsInteractiveWidget ? ', interactive-widget=resizes-content' : '' }}">
    <meta name="color-scheme" content="light">

    @isset($seo)
        @include('seo.head')
    @else
        <title>@yield('title', $title ?? '')</title>
        @isset($description)
            <meta name="description" content="{{ $description }}">
        @endisset
        @isset($robots)
            <meta name="robots" content="{{ $robots }}">
        @endisset
    @endisset

    @isset($pwa)
        @include('pwa.head')
    @else
        {{-- Meta etiketi CSS değişkeni okuyamaz: varsayılan, tokens.css'teki --color-background değerinden okunur (ikinci bir kopya yoktur).
             SEO ayarında tema rengi varsa etiketi SEO bloğu zaten basmıştır. --}}
        @unless (isset($seo) && filled($seo->themeColor))
            <meta name="theme-color" content="{{ $themeColor ?? app(\App\Support\DesignSystem\TokenCatalog::class)->value('color-background') }}">
        @endunless
    @endisset

    {{-- En çok iki yazı tipi ön yüklemesi: gövde (400) ve başlık (600); her dosya beş dilin harflerini taşır. Yazı tipi, stilin geldiği kökenden
         istenir: Vite geliştirme sunucusu çalışırken stil (ve yazı tipi adresi) :5183 kökenindedir, ön yükleme de oradan yapılır; böylece
         eşleşir ve sayfa yenilenince yedek yazı tipinden Geist'e geçiş görünmez. --}}
    @foreach (\App\Support\DesignSystem\FontFiles::PRELOAD as $font)
        <link rel="preload" href="{{ \App\Support\DesignSystem\FontFiles::preloadHref($font) }}" as="font" type="font/woff2" crossorigin>
    @endforeach

    @vite(['resources/css/entries/ds.css', 'resources/js/entries/ds.js'])
    @stack('head')
</head>
<body class="ui-document {{ $bodyClass ?? '' }}">
    <x-ui.skip-link />

    @yield('header')

    @if ($frame ?? true)
        {{-- Sayfa çerçevesi: kapın iki yanındaki ince dikey çizgiler (raylar) ana içerik ve alt bilgi boyunca kesintisiz iner --}}
        <div class="ui-page-frame">
            <div class="ui-page-frame-rails" aria-hidden="true">
                <div class="ui-page-frame-rail"></div>
                <div></div>
                <div class="ui-page-frame-rail"></div>
            </div>

            <main id="main" tabindex="-1" class="ui-document-main">
                @yield('content')
            </main>

            @yield('footer')
        </div>
    @else
        <main id="main" tabindex="-1" class="ui-document-main">
            @yield('content')
        </main>

        @yield('footer')
    @endif

    @yield('tabbar')

    @stack('scripts')
</body>
</html>
