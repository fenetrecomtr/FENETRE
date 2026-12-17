{{--
    İletişim listesi: ikon + etiket + değer satırları (telefon, e-posta, adres...). İkon boyutu tek: sm.
    Kullanım: <x-ui.contact-list variant="grid"><x-ui.contact-list.item icon="phone" :label="...">...</x-ui.contact-list.item></x-ui.contact-list>
    Props: variant grid (kart içi ızgara; etiket görünür) | compact (dar yan kutu; etiket yalnız ekran okuyucuya) | cards (her satır kendi kenarlıklı kutusunda; etiket görünür)
    Stil: `resources/css/ds/components/patterns.css`.
--}}
@use('App\Support\DesignSystem\DataVariants')

@props(['variant' => 'grid'])

@php
    $variant = DataVariants::for('contact-list')->variant($variant);
@endphp

<dl {{ $attributes->merge(['class' => 'ui-contact-list', 'data-variant' => $variant]) }}>{{ $slot }}</dl>
