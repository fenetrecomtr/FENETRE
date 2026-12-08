{{--
    SSS bölümü: tasarım sistemindeki `ui.section.faq-split` bileşeninin panel verisiyle sarmalayıcısı. Cevaplar süzülmüş zengin
    metindir (liste, bağlantı içerebilir); bu yüzden bileşen `html` kipinde çağrılır. JavaScript gerekmez.

    Değişkenler: $uid (sayfada tekil kimlik; SSS sayfasında `faq-{grup anahtarı}`), $title, $intro,
                 $items (question, answer: süzülmüş HTML), $headingTag (h2|h3),
                 $framed (true: sayfa düzeyi, bölüm çizgi taşır; false: blok sarmalayıcısı içinde çizgisiz).
--}}
<x-ui.section.faq-split
    :id="$uid"
    :title="$title"
    :description="filled($intro) ? $intro : null"
    :items="$items"
    :heading-tag="$headingTag"
    :framed="$framed"
    html
/>
