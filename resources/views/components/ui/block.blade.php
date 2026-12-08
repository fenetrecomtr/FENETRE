{{--
    Blok kabı: panelden gelen sayfa bloklarının (section) ortak sarmalayıcısı; dikey ritim ve zemin tonu burada, tek yerde uygulanır.
    Kullanım: <x-ui.block id="fiyatlar" spacing="lg" tone="muted"> ...section... </x-ui.block> (sayfayı `BlockRenderer` kurar)
    Props: spacing sm | md (varsayılan) | lg dikey boşluk; tone default | muted | brand zemin (koyu zemin yoktur); `id` sayfa içi bağ hedefidir
    Stil: `resources/css/ds/components/layout.css`.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'spacing' => 'md',
    'tone' => 'default',
])

@php
    $spacing = PrimitiveVariants::option('block.spacing', $spacing);
    $tone = PrimitiveVariants::option('block.tone', $tone);
@endphp

<div {{ $attributes->class("ui-block") }} data-spacing="{{ $spacing }}" data-tone="{{ $tone }}">{{ $slot }}</div>
