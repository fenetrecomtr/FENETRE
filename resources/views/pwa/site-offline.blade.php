{{--
    Genel sitenin çevrimdışı yedek sayfası: bağımsız HTML (uygulama CSS/JS'sine bağımlı değil), beş dil bir arada. Hizmet çalışanı
    bunu kurulumda önbelleğe alır; ağ yokken gezinme isteğine bu sayfa döner. Stil/betik tek dosyadır (`public/errors/errors.css`
    ve `errors.js`; çalışan bunları da kurulumda saklar): satır içi stil/betik yoktur, koyu tema yoktur.
    Değişkenler: $siteName, $defaultLocale, $locales, $iconUrl (panel ayarlarından), $themeColor (site zinciri: `SiteThemeColor`),
    $languageCookie (dil tercihi çerezinin adı).
--}}
<!DOCTYPE html>
<html lang="{{ $defaultLocale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="{{ $themeColor }}">
    <title>{{ __('site_system_surfaces.offline.title', [], $defaultLocale) }} - {{ $siteName }}</title>
    <link rel="stylesheet" href="/errors/errors.css">
    <script src="/errors/errors.js" defer></script>
</head>
<body>
    <main data-reload-online data-language-cookie="{{ $languageCookie }}">
        {{-- Her dil kendi bölümünde; varsayılan dil görünür; adres öneki, dil tercihi ya da tarayıcı dili betikle seçilir (başlık, belge dili ve gövde birlikte). --}}
        @foreach ($locales as $locale)
            <section class="sys-page" lang="{{ $locale }}" data-locale="{{ $locale }}" data-title="{{ __('site_system_surfaces.offline.title', [], $locale) }} - {{ $siteName }}" @if ($locale !== $defaultLocale) hidden @endif>
                <span class="error-icon">{{ svg('heroicon-o-signal-slash', ['aria-hidden' => 'true', 'focusable' => 'false']) }}</span>
                <h1>{{ __('site_system_surfaces.offline.title', [], $locale) }}</h1>
                <p>{{ __('site_system_surfaces.offline.body', [], $locale) }}</p>
                <div class="sys-actions">
                    {{-- Boş href geçerli adrese döner: hizmet çalışanı sayfayı istenen adreste sunduğundan istek yeniden denenir. --}}
                    <x-sys.button href="">{{ __('site_system_surfaces.offline.retry', [], $locale) }}</x-sys.button>
                </div>
            </section>
        @endforeach

        <x-sys.brand :icon="$iconUrl" :name="$siteName" />
    </main>
</body>
</html>
