<?php

/*
| Genel site blogu: dizin, kategori, etiket ve yazar sayfaları ile yazı sayfası. Yazı içeriği CMS çevirisindedir.
*/

return [
    'index' => [
        'eyebrow' => 'Rehberler ve Notlar',
        'note' => 'Uygulamadan öğrenilenler.',
    ],
    // Sayfa başlığı sahnesi (`x-ui.iso-scene` press): etiket sayfa başlığına sığar (en çok 24), alt yazı en çok 48 karakter.
    'scene' => [
        'post1' => 'ERP ve CRM tek yerde',
        'topic1' => 'Uygulamalı rehberler',
        'post2' => 'Kur farkında marj',
        'topic2' => 'Fiyatlandırma ve satış notları',
        'post3' => 'Tek tıkla güncelleme',
        'topic3' => 'Ürün ve sürüm haberleri',
    ],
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
