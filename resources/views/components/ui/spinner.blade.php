{{--
    Döndürücü (yükleniyor göstergesi). Kullanım: <x-ui.spinner /> · <x-ui.spinner size="sm" decorative />
    Props: size sm 14px | md 16px | lg 18px; label erişilebilir ad (varsayılan çeviri "Yükleniyor");
           decorative  true ise ekran okuyucudan gizlenir (örn. düğme içinde, metin zaten durumu söylüyorsa).
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'size' => 'md',
    'label' => null,
    'decorative' => false,
])

@php
    $size = PrimitiveVariants::for('spinner')->size($size);
    $accessibility = $decorative
        ? ['aria-hidden' => 'true', 'focusable' => 'false']
        : ['role' => 'status', 'aria-label' => $label ?? __('ds.loading')];
@endphp

<svg {{ $attributes->merge(['class' => 'ui-spinner', 'data-size' => $size, 'viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '2.5'])->merge($accessibility) }}>
    {{-- Soluk halka + dönen yay --}}
    <circle cx="12" cy="12" r="9" opacity="0.2" />
    <path d="M21 12a9 9 0 0 0-9-9" stroke-linecap="round" />
</svg>
