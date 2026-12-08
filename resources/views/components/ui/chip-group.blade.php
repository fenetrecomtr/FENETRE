{{--
    Çip grubu: süzgeç çiplerini sarmalı satırda dizer (blog kategorileri, arama türleri). Çip içindeki sayaç: <span class="ui-chip-count">12</span>.
    `as` kökü belirler: `nav` (varsayılan; yalnız bağlantı çipleri `<a>` = gezinti), `group` (açma/kapama ya da kaldırılabilir çipler:
    `role="group"`, gezinti bölgesi değildir). `label` ekran okuyucuya bölgenin adını verir. Çipler `x-ui.chip`tir.
    Props: label (zorunlu); as nav | group
    Stil: `resources/css/ds/components/patterns.css`.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props(['label', 'as' => 'nav'])

@php
    $as = PrimitiveVariants::option('chip-group.as', $as);
@endphp

@if ($as === 'nav')
    <nav {{ $attributes->merge(['class' => 'ui-chip-group', 'aria-label' => $label]) }}>{{ $slot }}</nav>
@else
    <div {{ $attributes->merge(['class' => 'ui-chip-group', 'role' => 'group', 'aria-label' => $label]) }}>{{ $slot }}</div>
@endif
