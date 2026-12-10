<?php

/*
| Genel site: yol ara kelimeleri (kategori/etiket/yazar) ve sistem sayfası tohum adresleri.
*/

return [
    'segments' => [
        'category' => 'category',
        'tag' => 'tag',
        'author' => 'author',
    ],
    'system_slugs' => [
        'home' => 'home',
        'pricing' => 'pricing',
        'compare' => 'compare',
        'product_erp' => 'erp',
        'product_crm' => 'crm',
        'modules_index' => 'modules',
        'blog_index' => 'blog',
        'contact' => 'contact',
        'faq' => 'faq',
        'about' => 'about',
        'privacy' => 'privacy',
        'terms' => 'terms',
        'cookies' => 'cookies',
        'kvkk' => 'kvkk',
        'impressum' => 'legal-notice',
        'search' => 'search',
        'not_found' => 'not-found',
    ],

    /* Sayfa kabuğu (üst bar, alt bilgi): panelden girilmemiş değerlerin varsayılan metinleri. */
    'chrome' => [
        'footer_product' => 'Product',
        'footer_company' => 'Company',
        'customer_area' => 'Customer Area',
        'copyright_default' => '© :year :site. All rights reserved.',
    ],

    /* Artisan komutları (`site:warm`, `site:starter-menu`). */
    'commands' => [
        'warm_invalid_locale' => 'Unsupported locale: :locale',
        'warm_disabled' => 'The page cache is disabled; nothing to warm.',
        'warmed' => 'Page cache warmed: :warmed pages succeeded, :failed pages failed.',
        'starter_menu_filled' => 'The header menu already has items; the starter menu was not installed and nothing changed.',
        'starter_menu_dry' => 'The header menu is empty. Run the command with --apply to install the starter menu.',
        'starter_menu_unavailable' => 'The starter menu could not be installed: seed the system pages and menu locations first.',
        'starter_menu_installed' => 'Starter menu installed: :count item added.|Starter menu installed: :count items added.',
    ],
];
