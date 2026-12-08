{{--
    Hücre ızgarasının tek hücresi: iç boşluk ve çizgiler `ui-cell-grid` tarafından verilir. Hücre içeriği serbesttir (başlık, metin, düğme).
    Props: yok; ek sınıf ve öznitelikler kök <div>'e geçer.
--}}
<div {{ $attributes->merge(['class' => 'ui-cell-grid-cell']) }}>{{ $slot }}</div>
