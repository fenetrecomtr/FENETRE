{{--
    Çağrı bandı: başlık, kısa metin ve eylem düğmeleri.
    Veri: $uid, $title, $text, $actions, $tone brand|muted
--}}
<x-ui.section.cta-band :id="$uid" :title="$title" :description="$text ?: null" :actions="$actions" :tone="$tone" />
