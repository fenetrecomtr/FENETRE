{{--
    Logo bulutu: kayan logo şeridi (duraklatılabilir, azaltılmış harekette durağan) ya da çizgili hücre ızgarası.
    Veri: $uid, $heading, $items [name, src, alt, href, width], $rows 1|2, $grid (true: hücre ızgarası)
--}}
<x-ui.section.logo-wall-marquee :id="$uid" :title="$heading" :items="$items" :rows="$rows" :grid="$grid" />
