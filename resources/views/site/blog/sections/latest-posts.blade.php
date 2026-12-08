{{--
    "Son Yazılar" bloğu: tasarım sistemi blog-feed section'ını blok verisiyle doldurur (`LatestPostsMapper`).
    Veri: $title, $featured (öne çıkan yazı dizisi ya da null), $posts (diğer yazılar), $link (blog dizini bağlantısı ya da null).
--}}
<x-ui.section.blog-feed :title="$title" :featured="$featured" :posts="$posts" :link="$link" />
