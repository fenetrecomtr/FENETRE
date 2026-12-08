{{--
    Sade hata bloğu (site düzeni dışı ve statik bakım sayfası). Her hata çıkış sunar: ana sayfa ve arama bağlantıları veritabanına
    bağlı değildir (dil öneki ve arama adresi yalnız config ve dil dosyasından, göreli yol). Girdi: $status; isteğe bağlı $title, $message (verilmezse
    `ops_errors` dil dosyasından), $reference (istek kimliği), $withReload (çevrimdışı olduğunda yenilesin mi; yalnız betik için).
    Kimlik yalnız destek ekibine iletilmek üzere gösterilir; özel veri ya da istisna iletisi içermez.
    `data-locale` statik sayfadaki dil seçici betiği içindir (`public/errors/errors.js`).
--}}
@php
    $copy = \App\Site\Errors\ErrorPage::copyKey($status);
    $locale = app()->getLocale();
    $prefix = $locale === config('locales.default') || ! array_key_exists($locale, (array) config('locales.supported')) ? '' : '/'.$locale;
@endphp
<section class="sys-page" lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-locale="{{ app()->getLocale() }}" data-title="{{ $title ?? __('ops_errors.'.$copy.'.title') }}">
    <p class="error-code"><span class="sys-sr-only">{{ __('site_system_surfaces.errors.status_label') }} </span>{{ $status }}</p>
    <h1>{{ $title ?? __('ops_errors.'.$copy.'.title') }}</h1>
    <p>{{ $message ?? __('ops_errors.'.$copy.'.message') }}</p>
    @if (! empty($reference))
        <p class="error-reference">{{ __('ops_errors.reference') }}: <code>{{ $reference }}</code></p>
    @endif
    <p class="sys-actions">
        <x-sys.button :href="$prefix.'/'">{{ __('site_system_surfaces.errors.home') }}</x-sys.button>
        <x-sys.button variant="outline" :href="$prefix.'/'.__('site.system_slugs.search').'/'">{{ __('site_system_surfaces.errors.search_submit') }}</x-sys.button>
    </p>
</section>
