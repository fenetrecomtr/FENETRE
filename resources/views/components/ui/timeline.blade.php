{{--
    Zaman çizelgesi: sıralı <ol>; her madde bir olay/adım. Alt bileşen: timeline.item.
    Props:  variant  default (nokta + çizgi) | icon (içinde ikonlu yuvarlak işaret)
            size     sm | md
            label    listenin erişilebilir adı (yanında görünür başlık yoksa verin)
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'variant' => 'default',
    'size' => 'md',
    'label' => null,
])

@php
    $variant = DataVariants::for('timeline')->variant($variant);
    $size = DataVariants::for('timeline')->size($size);
@endphp

<ol {{ $attributes->merge(['class' => 'ui-timeline', 'data-variant' => $variant, 'data-size' => $size, 'aria-label' => $label]) }}>{{ $slot }}</ol>
