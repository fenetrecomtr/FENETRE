{{--
    Seçenek grubu: onay kutusu / radyo düğmesi listesi (`x-ui.field fieldset` içinde). Tek aralık ölçeği; dikey ya da yan yana.
    Props: layout stack (varsayılan; dikey) | row (yan yana, sığmazsa sarar)
    Stil: `resources/css/ds/components/patterns.css`.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props(['layout' => 'stack'])

@php
    $layout = PrimitiveVariants::option('choice-group.layout', $layout);
@endphp

<div {{ $attributes->merge(['class' => 'ui-choice-group', 'data-layout' => $layout]) }}>{{ $slot }}</div>
