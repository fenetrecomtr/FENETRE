{{--
    Sade hata düzeni: site bağlamı dışındaki her hata (panel, API, webhook, rotası çözülemeyen istek, bakım kipi) bunu kullanır.
    Satır içi stil/betik YOKTUR (herkese açık CSP'ye uyar); stil `public/errors/errors.css` tek dosyasındadır ve uygulama
    varlıklarına (Vite) bağlı değildir. Sayfa başlığı yalnız durum adıdır: marka/alan adı yazılmaz.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="{{ app(\App\Support\DesignSystem\TokenCatalog::class)->color('color-background') }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title')</title>
    <link rel="preload" href="{{ asset(\App\Support\DesignSystem\FontFiles::REGULAR) }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('errors/errors.css') }}">
</head>
<body>
    <main>
        @yield('content')
    </main>
</body>
</html>
