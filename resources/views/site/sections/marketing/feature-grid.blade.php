{{--
    Özellik ızgarası: asimetrik bento. Hücre kaplamaları ve tonları eşleyiciden gelir (columns seçeneği + sayfadaki sıra).
    Veri: $uid, $heading, $description, $items [title, description, icon, href, points, stat, stat_label, span, tone]
--}}
<x-ui.section.feature-bento :id="$uid" :title="$heading" :description="$description ?: null" :items="$items" />
