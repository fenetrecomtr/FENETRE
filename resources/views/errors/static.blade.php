{{--
    Statik bakım/kesinti sayfası (`ops:errors:build` ile `public/errors/503.html` olarak üretilir). Uygulama çalışmadığında
    Nginx bunu sunar; dil seçilemediğinden desteklenen tüm diller alt alta yazılır ve `public/errors/errors.js` tarayıcı dilini seçer.
    Uygulama varlıklarına (Vite) bağlı değildir: yalnız `errors.css`, `errors.js` ve Geist yazı tipi dosyaları gerekir.
--}}
<!DOCTYPE html>
<html lang="{{ config('locales.default') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="{{ app(\App\Support\DesignSystem\TokenCatalog::class)->color('color-background') }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $titles }}</title>
    <link rel="preload" href="{{ \App\Support\DesignSystem\FontFiles::REGULAR }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/errors/errors.css">
    <script src="/errors/errors.js" defer></script>
</head>
<body>
    <main>
        @foreach ($locales as $locale)
            @php(app()->setLocale($locale))
            @include('errors.partials.page', ['status' => 503])
        @endforeach
    </main>
</body>
</html>
