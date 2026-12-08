{{--
    Metin + görsel bloğu: tasarım sistemindeki `ui.section.feature-split` bileşeninin panel verisiyle sarmalayıcısı.
    Veri: $uid, $title, $text, $bullets, $image {src, alt, width, height}|null, $position left|right, $actions
--}}
<x-ui.section.feature-split
    :id="$uid"
    :title="$title"
    :description="$text ?: null"
    :bullets="$bullets"
    :image="$image"
    :position="$position"
    :actions="$actions"
/>
