{{--
    Yazar satırı: avatar + ad (ya da verilen metin) yan yana. Yazı bilgisi satırı ve yazar sayfası başlığı aynı kalıbı kullanır.
    Kullanım: <x-ui.byline :name="$author['name']" :href="$author['path']" size="sm" />
              <x-ui.byline :name="$author['name']" size="md">12 yazı</x-ui.byline>
    Props: name  yazar adı (avatar baş harfleri ve varsayılan metin; zorunlu)
           href  verilirse ad bağlantı olur (yazar sayfası)
           size  avatar boyutu: sm (varsayılan) | md
    Slot:  varsa adın yerine metin olarak basılır (ör. yazı sayısı).
    Stil: `resources/css/ds/components/patterns.css`.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props(['name', 'href' => null, 'size' => 'sm'])

@php
    $size = PrimitiveVariants::for('byline')->size($size);
    $hasSlot = trim((string) $slot) !== '';
@endphp

<span {{ $attributes->merge(['class' => 'ui-byline']) }}>
    {{-- Ad hemen yanında yazılıysa avatar süstür (ad ekran okuyucuda bir kez okunur); yerine başka metin varsa adı avatar taşır. --}}
    <x-ui.avatar :name="$name" :size="$size" :decorative="! $hasSlot" />
    @if ($hasSlot)
        <span>{{ $slot }}</span>
    @elseif (filled($href))
        <x-ui.link :href="$href" variant="plain">{{ $name }}</x-ui.link>
    @else
        <span>{{ $name }}</span>
    @endif
</span>
