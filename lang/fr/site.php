<?php

/*
| Genel site: yol ara kelimeleri (kategori/etiket/yazar) ve sistem sayfası tohum adresleri.
*/

return [
    'segments' => [
        'category' => 'categorie',
        'tag' => 'etiquette',
        'author' => 'auteur',
    ],
    'system_slugs' => [
        'home' => 'accueil',
        'pricing' => 'tarifs',
        'compare' => 'comparatif',
        'product_erp' => 'erp',
        'product_crm' => 'crm',
        'modules_index' => 'modules',
        'blog_index' => 'blog',
        'contact' => 'contact',
        'faq' => 'questions-frequentes',
        'about' => 'a-propos',
        'privacy' => 'confidentialite',
        'terms' => 'conditions-utilisation',
        'cookies' => 'politique-cookies',
        'kvkk' => 'kvkk',
        'impressum' => 'mentions-legales',
        'search' => 'search',
        'not_found' => 'not-found',
    ],

    /* Sayfa kabuğu (üst bar, alt bilgi): panelden girilmemiş değerlerin varsayılan metinleri. */
    'chrome' => [
        'footer_product' => 'Produit',
        'footer_company' => 'Entreprise',
        'customer_area' => 'Espace client',
        'copyright_default' => '© :year :site. Tous droits réservés.',
    ],

    /* Artisan komutları (`site:warm`, `site:starter-menu`). */
    'commands' => [
        'warm_invalid_locale' => 'Langue non prise en charge : :locale',
        'warm_disabled' => 'Le cache des pages est désactivé ; rien à préchauffer.',
        'warmed' => 'Cache des pages préchauffé : :warmed pages réussies, :failed pages en échec.',
        'starter_menu_filled' => 'Le menu principal contient déjà des éléments ; le menu de départ n’a pas été installé et rien n’a changé.',
        'starter_menu_dry' => 'Le menu principal est vide. Lancez la commande avec --apply pour installer le menu de départ.',
        'starter_menu_unavailable' => 'Impossible d’installer le menu de départ : créez d’abord les pages système et les emplacements de menu.',
        'starter_menu_installed' => 'Menu de départ installé : :count élément ajouté.|Menu de départ installé : :count éléments ajoutés.',
    ],
];
