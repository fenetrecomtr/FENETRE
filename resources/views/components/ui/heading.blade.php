{{--
    Başlık: anlamsal düzey (h1-h6) ile görsel boyut ayrıdır. En büyük görsel boyut 2xl (20px) — büyük başlık YOK.
    Kullanım: <x-ui.heading level="2">Başlık</x-ui.heading> · <x-ui.heading level="2" size="base">Görsel olarak küçük h2</x-ui.heading>
    Props: level 1-6 (varsayılan 2); size xs | sm | base | lg | xl | 2xl (verilmezse düzeye göre: h1 2xl, h2 xl, h3 lg, h4 base, h5 sm, h6 xs);
           tone default | muted

    Başlık etiketi sözleşmesi (sistem genelinde üç ad, üç ayrı rol):
        level      (1-6 sayı) düzeyi ve varsayılan görsel boyutu birlikte belirleyen başlık bileşenleri: heading, section-head.
        as         (etiket adı) tipografisi bileşende SABİT olan bileşenler yalnız belge anahattındaki etiketi seçer: card.title, empty-state,
                   accordion.item (h2-h6), page-header (h1 | h2); kart ve boş durumda `p` de verilebilir.
        headingTag section bileşenlerinin başlık etiketi (h1-h3); bir section başka etiket taşıyan öğeler de içerdiğinden önekle ayrılır.
        align      yatay hizayı anlatır (page-header, table.head, hover-card); section-head'te eylemin dikey hizası `actionAlign` adını taşır.
--}}
@use('App\Support\DesignSystem\ComponentVariants')
@use('App\Support\DesignSystem\DataVariants')

@props([
    'level' => 2,
    'size' => null,
    'tone' => 'default',
])

@php
    $level = max(1, min(6, (int) $level));
    $contract = DataVariants::for('heading');
    $size = ComponentVariants::pick('x-ui.heading', 'size', $size, $contract->sizes, ['2xl', 'xl', 'lg', 'base', 'sm', 'xs'][$level - 1]);
    $tone = DataVariants::option('heading.tone', $tone);
@endphp

<h{{ $level }} {{ $attributes->merge(['class' => 'ui-heading', 'data-size' => $size, 'data-tone' => $tone]) }}>{{ $slot }}</h{{ $level }}>
