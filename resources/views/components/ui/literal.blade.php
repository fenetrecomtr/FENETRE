{{--
    Çevrilmeyen metin: alan adı, sürüm, e-posta, kart numarası gibi tarayıcı çevirisinin bozmaması gereken değerler (`translate="no"`).
    Kullanım: <x-ui.literal>{{ $domain }}</x-ui.literal> · <x-ui.literal mono>{{ $maskedKey }}</x-ui.literal>
    Props: as span (varsayılan) | code; mono  eş aralıklı anahtar/kod görünümü (`ui-key`: sabit genişlik, dar alanda sarar)
    Eş aralıklı yazı yalnız kod ve anahtar içindir.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'as' => 'span',
    'mono' => false,
])

@php
    $tag = PrimitiveVariants::option('literal.as', $as);
@endphp

<{{ $tag }} {{ $attributes->merge(['class' => $mono ? 'ui-key' : null, 'translate' => 'no']) }}>{{ $slot }}</{{ $tag }}>
