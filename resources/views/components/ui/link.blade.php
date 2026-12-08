{{--
    Bağlantı. Kullanım: <x-ui.link href="/yol">Metin</x-ui.link> · <x-ui.link href="https://..." external>Dış kaynak</x-ui.link>
    Props: href (zorunlu); variant default (altı çizili) | muted | plain; external  yeni sekmede açar + güvenli rel + ikon + ekran okuyucu notu;
           current  geçerli sayfa (aria-current="page"); hit  satır içi olmayan, tek başına duran bağlantıya görünmez 44x44 alan ekler.
    Metin içi bağlantıda `hit` KULLANILMAZ: satırlar arası alanlar örtüşür.
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'href',
    'variant' => 'default',
    'external' => false,
    'current' => false,
    'hit' => false,
])

@php
    $variant = DataVariants::for('link')->variant($variant);
    $classes = 'ui-link'.($hit ? ' hit-area press' : '');
@endphp

<x-ui.anchor :href="$href" :current="$current" :external="$external" :icon="true" {{ $attributes->merge([
    'class' => $classes,
    'data-variant' => $variant,
    'data-hit' => $hit ? true : null,
]) }}>
    {{ $slot }}
</x-ui.anchor>
