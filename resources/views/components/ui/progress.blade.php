{{--
    İlerleme çubuğu: yerel <progress> öğesi (JS'siz, erişilebilir, satır içi stil yok). Değer verilmezse belirsiz (indeterminate) animasyon.
    Props:  value    mevcut değer (null = belirsiz)
            max      üst sınır (varsayılan 100)
            id       etiket kimliği (aynı sayfada aynı etiketli birden çok çubuk için benzersizlik); verilmezse rastgele üretilir
            label    görünür etiket (çubuğun erişilebilir adı da budur); yoksa ekran okuyucuya genel "İlerleme" adı verilir
            showValue  true ise sağda yüzde metni (yerel biçimli)
            valueText  okunur değer metni (`aria-valuetext`; ör. "3 / 5 adım"); verilmezse ekran okuyucu yüzdeyi okur
            variant  default | success | warning | destructive
            size     sm (4px) | md (8px)
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'value' => null,
    'max' => 100,
    'label' => null,
    'id' => null,
    'showValue' => false,
    'valueText' => null,
    'variant' => 'default',
    'size' => 'md',
])

@php
    $variant = DataVariants::for('progress')->variant($variant);
    $size = DataVariants::for('progress')->size($size);
    $max = max(1, (float) $max);
    $labelId = filled($label) ? ($id ?? 'progress-'.\Illuminate\Support\Str::random(8)) : null;
    $percent = $value === null ? null : (int) round(min(max((float) $value, 0), $max) / $max * 100);
    $percentText = $percent === null ? null : \Illuminate\Support\Number::percentage($percent, locale: app()->getLocale());
@endphp

<div {{ $attributes->merge(['class' => 'ui-progress', 'data-variant' => $variant, 'data-size' => $size]) }}>
    @if (filled($label) || ($showValue && $percent !== null))
        <div class="ui-progress-head">
            @if (filled($label))
                <span class="ui-progress-label" id="{{ $labelId }}">{{ $label }}</span>
            @endif
            @if ($showValue && $percent !== null)
                <span class="ui-progress-value" aria-hidden="true">{{ $percentText }}</span>
            @endif
        </div>
    @endif
    <progress class="ui-progress-bar" max="{{ $max }}" @if ($value !== null) value="{{ $value }}" @endif @if ($labelId) aria-labelledby="{{ $labelId }}" @else aria-label="{{ __('ds_data.progress') }}" @endif @if (filled($valueText)) aria-valuetext="{{ $valueText }}" @endif>{{ $percentText }}</progress>
</div>
