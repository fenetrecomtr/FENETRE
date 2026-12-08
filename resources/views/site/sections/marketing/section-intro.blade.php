{{--
    Bölüm girişi: tasarım sistemindeki `ui.section.intro` bileşeninin panel verisiyle sarmalayıcısı.
    Veri: $uid, $title, $eyebrow, $text
--}}
<x-ui.section.intro :id="$uid" :title="$title" :eyebrow="$eyebrow ?: null" :description="$text ?: null" />
