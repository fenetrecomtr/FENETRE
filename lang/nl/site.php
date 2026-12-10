<?php

/*
| Genel site: yol ara kelimeleri (kategori/etiket/yazar) ve sistem sayfası tohum adresleri.
*/

return [
    'segments' => [
        'category' => 'categorie',
        'tag' => 'tag',
        'author' => 'auteur',
    ],
    'system_slugs' => [
        'home' => 'startpagina',
        'pricing' => 'prijzen',
        'compare' => 'vergelijking',
        'product_erp' => 'erp',
        'product_crm' => 'crm',
        'modules_index' => 'modules',
        'blog_index' => 'blog',
        'contact' => 'contact',
        'faq' => 'veelgestelde-vragen',
        'about' => 'over-ons',
        'privacy' => 'privacy',
        'terms' => 'voorwaarden',
        'cookies' => 'cookiebeleid',
        'kvkk' => 'kvkk',
        'impressum' => 'bedrijfsgegevens',
        'search' => 'search',
        'not_found' => 'not-found',
    ],

    /* Sayfa kabuğu (üst bar, alt bilgi): panelden girilmemiş değerlerin varsayılan metinleri. */
    'chrome' => [
        'footer_product' => 'Product',
        'footer_company' => 'Bedrijf',
        'customer_area' => 'Klantenomgeving',
        'copyright_default' => '© :year :site. Alle rechten voorbehouden.',
    ],

    /* Artisan komutları (`site:warm`, `site:starter-menu`). */
    'commands' => [
        'warm_invalid_locale' => 'Niet-ondersteunde taal: :locale',
        'warm_disabled' => 'De paginacache is uitgeschakeld; er valt niets op te warmen.',
        'warmed' => 'Paginacache opgewarmd: :warmed pagina’s gelukt, :failed pagina’s mislukt.',
        'starter_menu_filled' => 'Het hoofdmenu bevat al items; het startmenu is niet geïnstalleerd en er is niets gewijzigd.',
        'starter_menu_dry' => 'Het hoofdmenu is leeg. Voer de opdracht uit met --apply om het startmenu te installeren.',
        'starter_menu_unavailable' => 'Het startmenu kon niet worden geïnstalleerd: maak eerst de systeempagina’s en menulocaties aan.',
        'starter_menu_installed' => 'Startmenu geïnstalleerd: :count item toegevoegd.|Startmenu geïnstalleerd: :count items toegevoegd.',
    ],
];
