{{--
    Ekran görüntüsü galerisi: tasarım sistemindeki `ui.section.screenshot-gallery` bileşeninin panel verisiyle sarmalayıcısı.
    Veri: $uid, $heading, $items [src, alt, caption, width, height]
--}}
<x-ui.section.screenshot-gallery :id="$uid" :title="$heading" :items="$items" />
