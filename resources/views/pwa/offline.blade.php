{{-- Çevrimdışı yedek sayfası: bağımsız HTML (uygulama CSS/JS'sine bağımlı değil), beş dil bir arada. --}}
<!DOCTYPE html>
<html lang="{{ $defaultLocale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="{{ $themeColor }}" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="{{ $themeColorDark }}" media="(prefers-color-scheme: dark)">
    <title>{{ __('pwa.offline.title', [], $defaultLocale) }} - {{ $siteName }}</title>
    <style>
        :root {
            --page: {{ $backgroundColor }};
            --text: {{ $textColor }};
            --muted: {{ $mutedColor }};
            --accent: {{ $themeColor }};
            --on-accent: {{ $onThemeColor }};
        }

        @media (prefers-color-scheme: dark) {
            :root { --page: {{ $themeColorDark }}; --text: {{ $textColorDark }}; --muted: {{ $mutedColorDark }}; --accent: {{ $textColorDark }}; --on-accent: {{ $textColor }}; }
        }

        * { box-sizing: border-box; }

        body {
            display: grid;
            min-height: 100vh;
            min-height: 100dvh;
            margin: 0;
            padding: env(safe-area-inset-top) env(safe-area-inset-right) env(safe-area-inset-bottom) env(safe-area-inset-left);
            place-items: center;
            background: var(--page);
            color: var(--text);
            font: 16px/1.5 {!! $fontFamily !!};
            text-align: center;
        }

        main { max-width: 26rem; padding: 2rem 1.5rem; }
        svg { width: 4rem; height: 4rem; color: var(--muted); }
        h1 { margin: 1rem 0 .5rem; font-size: 1.5rem; }
        p { margin: 0 0 1.5rem; color: var(--muted); }

        .retry {
            display: inline-block;
            min-width: 11rem;
            padding: .8rem 1.5rem;
            border-radius: 0;
            background: var(--accent);
            color: var(--on-accent);
            font-weight: 600;
            text-decoration: none;
        }

        .retry:focus-visible { outline: 3px solid var(--text); outline-offset: 3px; }
        .site { margin-top: 2rem; color: var(--muted); font-size: .875rem; }
    </style>
</head>
<body>
    <main>
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 8.735 8.735m0 0a.374.374 0 1 1 .53.53m-.53-.53.53.53m0 0L21 21M14.652 9.348a3.75 3.75 0 0 1 0 5.304m2.121-7.425a6.75 6.75 0 0 1 0 9.546m2.121-11.667c3.808 3.807 3.808 9.98 0 13.788m-9.546-4.242a3.733 3.733 0 0 1-1.06-2.122m-1.061 4.243a6.75 6.75 0 0 1-1.625-6.929m-.496 9.05c-3.068-3.067-3.664-7.67-1.79-11.334M12 12h.008v.008H12V12Z"/>
        </svg>

        {{-- Her dil kendi bölümünde; varsayılan dil görünür, tarayıcı dili betikle seçilir. --}}
        @foreach ($locales as $locale)
            <section lang="{{ $locale }}" data-locale="{{ $locale }}" data-title="{{ __('pwa.offline.title', [], $locale) }} - {{ $siteName }}" @if ($locale !== $defaultLocale) hidden @endif>
                <h1>{{ __('pwa.offline.title', [], $locale) }}</h1>
                <p>{{ __('pwa.offline.body', [], $locale) }}</p>
                {{-- Boş href geçerli adrese döner: hizmet çalışanı sayfayı istenen adreste sunduğundan istek yeniden denenir. --}}
                <a class="retry" href="">{{ __('pwa.offline.retry', [], $locale) }}</a>
            </section>
        @endforeach

        <p class="site">{{ $siteName }}</p>
    </main>

    <script>
        // Tarayıcı dilini seç: başlık, belge dili ve gövde aynı bölümden gelir (karışık dil olmaz); bağlantı gelince sayfayı yenile.
        const sections = [...document.querySelectorAll('[data-locale]')];
        const preferred = (navigator.languages || []).map((l) => l.slice(0, 2).toLowerCase()).find((l) => sections.some((s) => s.dataset.locale === l));
        if (preferred) {
            sections.forEach((section) => {
                section.hidden = section.dataset.locale !== preferred;

                if (!section.hidden) {
                    document.title = section.dataset.title;
                    document.documentElement.lang = preferred;
                }
            });
        }
        window.addEventListener('online', () => location.reload());
    </script>
</body>
</html>
