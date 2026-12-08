{{--
    Seçim kutusu (yerel <select>: mobilde sistem seçicisi, klavye ve ekran okuyucu tam). Kullanım:
        <x-ui.select id="ulke" name="ulke" placeholder="Seçiniz"><option value="a">A</option></x-ui.select>
    Props: size sm 28px | md 32px | lg 36px; invalid  hata durumu; placeholder  verilirse boş değerli ilk seçenek olur.
    Çoklu seçimde (`multiple`) ok simgesi gösterilmez ve yükseklik içeriğe göre olur.
--}}
@aware(['for' => null, 'help' => null, 'error' => null, 'required' => false])

@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'size' => 'md',
    'invalid' => false,
    'placeholder' => null,
])

@php
    $size = PrimitiveVariants::for('select')->size($size);
    $multiple = $attributes->has('multiple');
    $aria = \App\Support\DesignSystem\FieldAria::attributes($attributes, $for, $help, $error, $invalid);
    $aria['required'] = \App\Support\DesignSystem\FieldAria::required($attributes, $for, (bool) ($required ?? false));
@endphp

<div class="ui-select">
    <select {{ $attributes->except('aria-describedby')->merge([
        'class' => 'ui-select-control',
        'data-size' => $size,
        ...$aria,
    ]) }}>
        @if (filled($placeholder))
            <option value="">{{ $placeholder }}</option>
        @endif
        {{ $slot }}
    </select>
    @unless ($multiple)
        <x-ui.icon name="chevron-up-down" size="sm" class="ui-select-icon" />
    @endunless
</div>
