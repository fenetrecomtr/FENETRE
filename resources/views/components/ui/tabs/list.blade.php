{{-- Sekme başlıkları şeridi; dar ekranda yatay kaydırılır, taşan kenarda solma gösterilir. İçine tabs.trigger konur. Props: label (zorunlu; sekme grubunun adı, ekran okuyucu). --}}
@props(['label'])

<div {{ $attributes->merge(['class' => 'ui-tabs-list', 'aria-label' => $label]) }}>{{ $slot }}</div>
