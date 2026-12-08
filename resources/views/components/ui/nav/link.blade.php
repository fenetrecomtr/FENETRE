{{--
    Gezinti bağlantısı: menü, alt bilgi, kenar çubuğu ve sekme çubuğunun ortak <a> öğesi.
    Bağlantı adresi panelden düzenlenebilir veri olduğu için tehlikeli şemalar (javascript:, data:, vbscript:) engellenir.

    Props: item    ['href', 'active', 'external'] taşıyan dizi/nesne (isteğe bağlı)
           href    item yerine doğrudan adres · current mevcut sayfa mı (aria-current="page") · external yeni sekmede mi açılır
    Adres boşsa (null/"") bağlantı değil düz <span> basılır; açıkça "#" verilirse bağlantı olarak kalır.
    Slot:  bağlantının içeriği. Dış bağlantıda ekran okuyucuya "yeni sekmede açılır" notu eklenir.
--}}
@props([
    'item' => null,
    'href' => null,
    'current' => null,
    'external' => null,
])

@php
    $target = $href ?? data_get($item, 'href');
    $current ??= (bool) data_get($item, 'active', false);
    $external ??= (bool) data_get($item, 'external', false);
@endphp

@if (blank($target))
    {{-- Adres verilmemiş öğe ölü "#" bağlantısı olmaz: odaklanamayan, bağlantı olmayan düz metin basılır. --}}
    <span {{ $attributes->except(['href', 'data-nav-focus']) }}>{{ $slot }}</span>
@else
    <x-ui.anchor :href="$target" :current="$current" :external="$external" {{ $attributes }}>
        {{ $slot }}
    </x-ui.anchor>
@endif
