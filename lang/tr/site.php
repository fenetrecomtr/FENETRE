<?php

/*
| Genel site: yol ara kelimeleri (kategori/etiket/yazar) ve sistem sayfası tohum adresleri.
*/

return [
    'segments' => [
        'category' => 'kategori',
        'tag' => 'etiket',
        'author' => 'yazar',
    ],
    'system_slugs' => [
        'home' => 'ana-sayfa',
        'pricing' => 'fiyatlandirma',
        'compare' => 'karsilastirma',
        'product_erp' => 'erp',
        'product_crm' => 'crm',
        'modules_index' => 'moduller',
        'blog_index' => 'blog',
        'contact' => 'iletisim',
        'faq' => 'sikca-sorulan-sorular',
        'about' => 'hakkimizda',
        'privacy' => 'gizlilik',
        'terms' => 'kullanim-kosullari',
        'cookies' => 'cerez-politikasi',
        'kvkk' => 'kvkk',
        'impressum' => 'yasal-kunye',
        'search' => 'search',
        'not_found' => 'not-found',
    ],

    /* Sayfa kabuğu (üst bar, alt bilgi): panelden girilmemiş değerlerin varsayılan metinleri. */
    'chrome' => [
        'footer_product' => 'Ürün',
        'footer_company' => 'Şirket',
        'customer_area' => 'Müşteri Alanı',
        'copyright_default' => '© :year :site. Tüm hakları saklıdır.',
    ],

    /* Artisan komutları (`site:warm`, `site:starter-menu`). */
    'commands' => [
        'warm_invalid_locale' => 'Desteklenmeyen dil: :locale',
        'warm_disabled' => 'Sayfa önbelleği kapalı; ısıtılacak bir şey yok.',
        'warmed' => 'Sayfa önbelleği ısıtıldı: :warmed sayfa tamam, :failed sayfa başarısız.',
        'starter_menu_filled' => 'Üst menü dolu; başlangıç menüsü kurulmadı, hiçbir öğe değiştirilmedi.',
        'starter_menu_dry' => 'Üst menü boş. Başlangıç menüsünü kurmak için komutu --apply ile çalıştırın.',
        'starter_menu_unavailable' => 'Başlangıç menüsü kurulamadı: önce sistem sayfaları ve menü konumları tohumlanmalı.',
        'starter_menu_installed' => 'Başlangıç menüsü kuruldu: :count öğe eklendi.',
    ],
];
