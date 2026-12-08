{{--
    Ayraç. Kullanım: <x-ui.separator /> · <x-ui.separator orientation="vertical" decorative /> · <x-ui.separator>veya</x-ui.separator>
    Props: orientation horizontal | vertical; decorative  true ise yalnız görsel (role="none"), içerik yapısını bölmüyorsa kullanılır.
    Slot doluysa ortada kısa metinli ayraç çizer (role="separator").
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'orientation' => 'horizontal',
    'decorative' => false,
])

@php
    $vertical = PrimitiveVariants::option('separator.orientation', $orientation) === 'vertical';
    $labelled = ! $vertical && trim((string) $slot) !== '';
    $base = ['class' => 'ui-separator', 'data-orientation' => $vertical ? 'vertical' : 'horizontal'];
@endphp

@if ($labelled)
    <div {{ $attributes->merge($base)->merge(['role' => $decorative ? 'none' : 'separator', 'data-labelled' => true]) }}>{{ $slot }}</div>
@elseif ($decorative || $vertical)
    <div {{ $attributes->merge($base)->merge($decorative ? ['role' => 'none'] : ['role' => 'separator', 'aria-orientation' => 'vertical']) }}></div>
@else
    <hr {{ $attributes->merge($base) }}>
@endif
