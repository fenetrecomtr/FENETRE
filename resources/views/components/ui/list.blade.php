{{--
    Liste. Alt bileşen: list.item. Düz, ikonlu, ayraçlı ve avatarlı biçimleri tek bileşen karşılar.
    Props:  variant     plain (ayraçsız) | divided (satır ayraçlı) | boxed (çerçeveli kutu, ayraçlı)
            marker      none | disc (madde imi) | decimal (numaralı; <ol> olur) | index (üstü çizgili, 01 02 03 sıra numaralı; <ol> olur)
            markerIcon  tüm maddelere uygulanan Heroicons adı (örn. "check"); madde kendi `icon` değeriyle ezebilir
            size        sm | md
    Madde kendi `icon`, `avatar` ya da `avatarName` değerini taşıyabilir; bağlantılı maddeler tüm satırı tıklanır yapar.
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'variant' => 'plain',
    'marker' => 'none',
    'markerIcon' => null,
    'size' => 'md',
])

@php
    $variant = DataVariants::for('list')->variant($variant);
    $marker = DataVariants::option('list.marker', $marker);
    $size = DataVariants::for('list')->size($size);
    $tag = in_array($marker, ['decimal', 'index'], true) ? 'ol' : 'ul';
@endphp

<{{ $tag }} {{ $attributes->merge(['class' => 'ui-list', 'data-variant' => $variant, 'data-marker' => $marker, 'data-size' => $size]) }}>
    {{ $slot }}
</{{ $tag }}>
