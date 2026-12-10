<?php

/*
| Genel site blogu: dizin, kategori, etiket ve yazar sayfaları ile yazı sayfası. Yazı içeriği CMS çevirisindedir.
*/

return [
    'feed' => [
        'title' => 'Tüm Yazılar',
    ],
    'filters' => [
        'label' => 'Kategoriler',
        'all' => 'Tümü',
    ],
    'empty' => [
        'title' => 'Henüz Yazı Yok',
        'text' => 'Bu bölümde yayımlanmış bir yazı bulunmuyor. Daha sonra tekrar bakın.',
    ],
    'pagination' => [
        'label' => 'Yazı Sayfaları',
    ],
    'term' => [
        'category' => 'Kategori',
        'tag' => 'Etiket',
        'author' => 'Yazar',
        'category_description' => ':name kategorisindeki :count yazı.',
        'tag_description' => ':name etiketine ait :count yazı.',
        'author_description' => ':name tarafından yazılan :count yazı.',
        'post_count' => ':count yazı',
    ],
    'author' => [
        'heading' => 'Yazar Hakkında',
        'all_posts' => ':name Adlı Yazarın Tüm Yazıları',
    ],
    'post_nav' => [
        'label' => 'Yazı Gezintisi',
        'previous' => 'Önceki Yazı',
        'next' => 'Sonraki Yazı',
    ],
    'related' => [
        'title' => 'İlgili Yazılar',
    ],
    'share' => [
        'label' => 'Paylaş',
        'on_network' => ':network ile Paylaş',
        'email' => 'E-posta',
        'by_email' => 'E-posta ile Paylaş',
    ],
    'latest_posts' => [
        'title' => 'Son Yazılar',
        'all' => 'Tüm Yazılar',
    ],
];
