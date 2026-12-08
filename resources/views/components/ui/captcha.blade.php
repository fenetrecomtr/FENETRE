{{--
    Cloudflare Turnstile alanı: sitedeki TEK bot doğrulama bileşeni. Bileşen yüklenene dek yer ayrılır; betik yüklenemezse
    (içerik engelleyici, ağ) dile uygun ileti görünür; JS kapalıysa `noscript` metni gösterilir.
    Kullanım: <x-ui.captcha :site-key="$key" :script-url="$url" :noscript="__('...noscript')" />          düz HTML formu
              <x-ui.captcha mode="explicit" :site-key="$key" :script-url="$url" />                        Livewire formu
    Props: siteKey  herkese açık site anahtarı; scriptUrl  Turnstile betik adresi; noscript  JS kapalıyken gösterilen metin;
           mode  auto (varsayılan; betik etiketi basılır, Turnstile kutuyu kendisi çizer ve formla yanıt gönderir)
                 | explicit (kutuyu `site-support.js` çizer, belirteci bileşene yazar ve sıfırlar; alan `wire:ignore` altındadır)
    Tema her zaman açıktır (site tek temalıdır) ve dil sayfa dilidir.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'siteKey',
    'scriptUrl',
    'noscript' => null,
    'mode' => 'auto',
])

@php
    $mode = PrimitiveVariants::option('captcha.mode', $mode);
    $explicit = $mode === 'explicit';
    $language = app()->getLocale();
@endphp

<div {{ $attributes->class(['ui-captcha'])->merge(['x-data' => $explicit ? null : 'uiCaptcha', 'data-captcha' => $mode, 'wire:ignore' => $explicit ? true : null]) }}>
    @if ($explicit)
        <div data-turnstile data-site-key="{{ $siteKey }}" data-script-url="{{ $scriptUrl }}" data-theme="light" data-size="flexible" data-language="{{ $language }}"></div>
    @else
        <div class="cf-turnstile" data-sitekey="{{ $siteKey }}" data-theme="light" data-size="flexible" data-language="{{ $language }}"></div>
    @endif

    <div data-captcha-error hidden>
        <x-ui.alert variant="warning">{{ __('ds_primitives.captcha_load_error') }}</x-ui.alert>
    </div>

    @if (filled($noscript))
        <noscript>
            <x-ui.alert variant="info">{{ $noscript }}</x-ui.alert>
        </noscript>
    @endif
</div>
@unless ($explicit)
    <script src="{{ $scriptUrl }}" async defer></script>
@endunless
