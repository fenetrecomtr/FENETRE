{{--
    E-posta tercih sayfası: oturumsuz, JS'siz, dizinlenmez. Yalnız kapatılabilir kategoriler değiştirilir;
    zorunlu iletiler (güvenlik, hesap, faturalama) bilgi notu olarak anılır. Stil, uygulama varlıklarına (Vite) bağlı olmayan
    sistem yüzeyi dosyasıdır (`public/errors/errors.css`, token karşılıkları): sayfa imzalı bağlantıdan tek başına açılır.
    Değişkenler: $locale, $brand, $action (imzalı adres), $categories (key, label, subscribed), $saved.
--}}
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>{{ __('comms_security.preferences.title') }} | {{ $brand }}</title>
    <link rel="preload" href="{{ asset(\App\Support\DesignSystem\FontFiles::REGULAR) }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('errors/errors.css') }}">
</head>
<body>
<main>
    <section class="sys-preferences" aria-labelledby="preference-title">
        <h1 id="preference-title">{{ __('comms_security.preferences.title') }}</h1>
        <p>{{ __('comms_security.preferences.intro', ['brand' => $brand]) }}</p>

        @if ($saved)
            <p class="sys-notice" role="status">{{ __('comms_security.preferences.saved') }}</p>
        @endif

        <x-ui.form :csrf="false" layout="plain" :action="$action">
            @foreach ($categories as $category)
                <x-sys.choice
                    :name="'subscribe['.$category['key'].']'"
                    :label="$category['label']"
                    :description="__('comms_security.preferences.descriptions.'.$category['key'])"
                    :checked="$category['subscribed']"
                />
            @endforeach

            <div class="sys-form-actions">
                <x-sys.button>{{ __('comms_security.preferences.save') }}</x-sys.button>
            </div>
        </x-ui.form>

        <p class="sys-note">{{ __('comms_security.preferences.mandatory') }}</p>
    </section>
</main>
</body>
</html>
