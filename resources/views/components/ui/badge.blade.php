{{--
    Rozet (durum/etiket). Kullanım: <x-ui.badge variant="success" dot>Aktif</x-ui.badge>
    Props: variant  default | secondary | outline | soft | destructive | success | warning | info
           size     sm 16px | md 20px | lg 24px
           icon     başa eklenen Heroicons adı; dot  başa durum noktası (renk tek ipucu olmasın diye metinle birlikte kullanılır)
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'variant' => 'default',
    'size' => 'md',
    'icon' => null,
    'dot' => false,
])

@php
    $contract = PrimitiveVariants::for('badge');
    $variant = $contract->variant($variant);
    $size = $contract->size($size);
@endphp

<span {{ $attributes->merge(['class' => 'ui-badge', 'data-variant' => $variant, 'data-size' => $size]) }}>
    @if ($dot)
        <span class="ui-badge-dot" aria-hidden="true"></span>
    @elseif ($icon)
        <x-ui.icon :name="$icon" size="sm" />
    @endif
    {{ $slot }}
</span>
