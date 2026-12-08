{{--
    Metin: paragraf, giriş, açıklama, üst etiket. Hepsi kompakt ölçektedir (en büyüğü 16px).
    Kullanım: <x-ui.text variant="lead">Giriş metni</x-ui.text> · <x-ui.text variant="eyebrow" as="span">Kategori</x-ui.text>
    Props: variant body | lead | small | caption | eyebrow; as p (varsayılan) | span | div | small | li;
           tone default | muted (başlık bileşeniyle aynı sözlük: soluk metin yalnız tone="muted")
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'variant' => 'body',
    'as' => 'p',
    'tone' => 'default',
])

@php
    $variant = DataVariants::for('text')->variant($variant);
    $tone = DataVariants::option('text.tone', $tone);
    $tag = DataVariants::option('text.as', $as);
@endphp

<{{ $tag }} {{ $attributes->merge(['class' => 'ui-text', 'data-variant' => $variant, 'data-tone' => $tone]) }}>{{ $slot }}</{{ $tag }}>
