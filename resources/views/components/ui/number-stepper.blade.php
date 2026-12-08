{{--
    Sayı adımlayıcı: yerel sayı girdisi + azalt/artır düğmeleri (adet, koltuk sayısı). Düğmeler yalnız JS varken görünür (`uiNumberStepper`);
    JS'siz hâli yalın sayı girdisidir. `min`, `max`, `step` yerel doğrulamadır; sınırdaki düğme `aria-disabled` olur.
    Kullanım: <x-ui.field for="seats" label="Koltuk Sayısı"> <x-ui.number-stepper id="seats" name="seats" value="1" min="1" max="50" /> </x-ui.field>
    Props: id  girdi kimliği (zorunlu); size sm 28px | md 32px | lg 36px; invalid  hata durumu. Diğer nitelikler (name, value, min, max, step, wire:model) girdiye geçer.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'id',
    'size' => 'md',
    'invalid' => false,
])

@php
    $size = PrimitiveVariants::for('number-stepper')->size($size);
@endphp

<div class="ui-number-stepper" x-data="uiNumberStepper">
    <x-ui.input-group :size="$size">
        <x-slot:prefix>
            <x-ui.button variant="ghost" size="icon-sm" icon="minus" :label="__('ds_primitives.stepper.decrease')" :aria-controls="$id" hidden x-ref="decrease" x-on:click="decrease" />
        </x-slot:prefix>
        <x-ui.input :id="$id" type="number" inputmode="numeric" :invalid="$invalid" {{ $attributes }} />
        <x-slot:suffix>
            <x-ui.button variant="ghost" size="icon-sm" icon="plus" :label="__('ds_primitives.stepper.increase')" :aria-controls="$id" hidden x-ref="increase" x-on:click="increase" />
        </x-slot:suffix>
    </x-ui.input-group>
</div>
