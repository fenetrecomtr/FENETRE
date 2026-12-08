{{--
    Akordeon: yerel <details>/<summary> tabanlı, JS'siz tam çalışır. Alt bileşen: accordion.item.
    Props:  variant  default (ayraçlı liste) | separated (her madde ayrı kart) | flush (çerçevesiz, yalnız ayraç)
            group    verilirse aynı anda yalnız bir madde açık kalır (yerel details `name` gruplaması); sayfada benzersiz olmalıdır.
                     Madde bu değeri @aware ile üst bileşenlerin verisinden okur: akordeon başka bir `group` taşıyan bir akordeonun
                     içine konuyorsa (iç içe) iç akordeona da açıkça `:group="null"` ya da kendi değeri verilmelidir.
    JS iyileştirmesi (uiAccordion): başlıklar arasında Yukarı/Aşağı/Home/End ile gezinme.
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'variant' => 'default',
    'group' => null,
])

@php
    $variant = DataVariants::for('accordion')->variant($variant);
@endphp

<div {{ $attributes->merge(['class' => 'ui-accordion', 'data-variant' => $variant, 'x-data' => 'uiAccordion']) }}>{{ $slot }}</div>
