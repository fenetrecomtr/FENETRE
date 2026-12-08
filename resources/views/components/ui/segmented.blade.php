{{--
    Bölümlü seçim (segmented control): birbirini dışlayan 2-5 seçenek, hemen etkili görünüm/dönem anahtarı (aylık/yıllık, liste/ızgara).
    Yerel radyo düğmeleri üzerine kuruludur: JS'siz çalışır, ok tuşları ve odak tarayıcıdan gelir, seçim formla gönderilir.
    Kullanım: <x-ui.segmented name="period" :label="__('Fatura Dönemi')" :options="['month' => 'Aylık', 'year' => 'Yıllık']" value="month" />
    Props: name  alan adı (zorunlu); label  grubun erişilebilir adı (zorunlu; görünmez başlık); options  değer => etiket;
           value  seçili değer (verilmezse ilk seçenek); size sm 28px | md 32px | lg 36px.
    Livewire: `wire:model` doğrudan verilir (her radyoya geçer). Seçenek sayısı 5'i aşıyorsa `x-ui.select` kullanın.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'name',
    'label',
    'options' => [],
    'value' => null,
    'size' => 'md',
])

@php
    $size = PrimitiveVariants::for('segmented')->size($size);
    $selected = (string) ($value ?? array_key_first($options));
@endphp

<fieldset {{ $attributes->only('class')->merge(['class' => 'ui-segmented', 'data-size' => $size]) }}>
    <legend class="ui-sr-only">{{ $label }}</legend>
    @foreach ($options as $optionValue => $optionLabel)
        <label class="ui-segmented-option">
            <input type="radio" class="ui-segmented-input" name="{{ $name }}" value="{{ $optionValue }}" @checked((string) $optionValue === $selected) {{ $attributes->except('class') }}>
            <span class="ui-segmented-label">{{ $optionLabel }}</span>
        </label>
    @endforeach
</fieldset>
