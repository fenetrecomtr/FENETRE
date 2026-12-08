{{--
    Tanım listesi (dl): terim/değer çiftleri. Alt bileşen: description-list.item.
    Props:  variant  stacked (terim üstte) | inline (terim solda, değer sağda; dar ekranda üst üste) | divided (inline + satır ayraçlı)
            size     sm | md
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'variant' => 'stacked',
    'size' => 'md',
])

@php
    $variant = DataVariants::for('description-list')->variant($variant);
    $size = DataVariants::for('description-list')->size($size);
@endphp

<dl {{ $attributes->merge(['class' => 'ui-dl', 'data-variant' => $variant, 'data-size' => $size]) }}>{{ $slot }}</dl>
