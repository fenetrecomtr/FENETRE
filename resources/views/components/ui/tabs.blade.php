{{--
    Sekmeler (shadcn Tabs mantığı: tabs > tabs.list > tabs.trigger, tabs.panel). JS'siz çalışır: her sekme gizli bir radyo düğmesi + etikettir,
    görünen panel CSS (:has + :checked) ile seçilir. Alpine iyileştirmesi (uiTabs) ARIA sekme rollerini, ok/Home/End gezinmesini ve
    seçili sekmenin kaydırılıp görünür kılınmasını ekler.
    Props:  name     sayfada benzersiz grup adı (zorunlu; radyo grubu + kimlikler buradan türer)
            value    başlangıçta seçili sekmenin değeri (verilmezse ilk sekme)
            variant  line (alt çizgili) | pill (hap kutulu)
            size     sm | md
    Sınır: JS'siz çalışmada tek gruptaki sekme sayısı en çok 8'dir (CSS sırası seçicileri bu kadar tanımlıdır); JS varken sınır yoktur
    (`uiTabs` seçili panele `data-selected` yazar). Paneller kökün doğrudan çocuğudur, sıraları sekme sırasıyla aynı olmalıdır.
    Yön: sekmeler yatay dizilir; ok tuşları yazı yönüne uyar (RTL'de ters).
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'name',
    'value' => null,
    'variant' => 'line',
    'size' => 'md',
])

@php
    $variant = DataVariants::for('tabs')->variant($variant);
    $size = DataVariants::for('tabs')->size($size);
@endphp

<div {{ $attributes->merge(['class' => 'ui-tabs', 'data-variant' => $variant, 'data-size' => $size, 'x-data' => 'uiTabs']) }}>{{ $slot }}</div>
