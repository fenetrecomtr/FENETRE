{{--
    Blok kabı: `BlockRenderer` her blok çıktısını bu görünümle sarar (ortak boşluk, zemin tonu, sayfa içi bağ hedefi).
    Veri: $anchor (id ya da null), $spacing (sm|md|lg), $tone (default|muted|brand), $output (eşleyicinin hazır HTML'i).
--}}
<x-ui.block :id="$anchor" :spacing="$spacing" :tone="$tone">{!! $output !!}</x-ui.block>
