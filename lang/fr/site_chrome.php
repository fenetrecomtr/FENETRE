<?php

/*
| Genel site sayfa kabuğu metinleri: alt sekme çubuğu, arama düğmesi, duyuru bandı, onay (çerez) bandı, iletişim satırları ve
| başlangıç menüsü (`starter`, `starter_pages`). Sütun başlıkları ve telif varsayılanı `site.php` içindeki `chrome` grubundadır;
| dil önerisi metinleri `ds_navigation.php` içindeki `language_suggest` grubundadır.
*/

return [
    'tab_home' => 'Accueil',
    'tab_more' => 'Plus',

    /* Alt sekme çubuğunun sistem sayfası türüne göre kısa adları (dar hücreye tek satır sığar). */
    'tab_labels' => [
        'product_erp' => 'ERP',
        'product_crm' => 'CRM',
        'modules_index' => 'Modules',
        'pricing' => 'Tarifs',
        'compare' => 'Comparer',
        'blog_index' => 'Blog',
        'contact' => 'Contact',
        'about' => 'À propos',
        'faq' => 'FAQ',
    ],
    'search' => 'Rechercher',
    'announcement' => [
        'label' => 'Annonce',
        'dismiss' => 'Fermer l’annonce',
    ],
    'consent' => [
        'preferences' => 'Préférences de cookies',
        'title' => 'Préférences relatives aux cookies',
        'description' => 'Nous utilisons les cookies nécessaires au fonctionnement du site ; les autres cookies ne sont activés qu’avec votre accord.',
        'accept' => 'Accepter',
        'decline' => 'Refuser',
        'policy' => 'Politique relative aux cookies',
    ],
    'contact' => [
        'phone' => 'Téléphone',
        'email' => 'E-mail',
        'address' => 'Adresse',
    ],

    /* Boş üst menüye kurulan başlangıç ağacının etiketleri (`StarterMenu`). */
    'starter' => [
        'home' => 'Accueil',
        'company' => 'Entreprise',
        'services' => 'Nos services',
        'products' => 'Produits',
        'plans' => 'Offres',
        'erp' => 'ERP',
        'crm' => 'CRM',
        'erp_crm' => 'ERP/CRM',
        'talk' => 'Parlons-en',
        'references' => 'Références',
        'projects' => 'Nos projets',
        'blog' => 'Blog',
        'contact' => 'Contact',
    ],

    /* Başlangıç ağacının açtığı boş taslak sayfalar. */
    'starter_pages' => [
        'references' => ['title' => 'Références', 'slug' => 'references'],
        'projects' => ['title' => 'Nos projets', 'slug' => 'nos-projets'],
    ],
];
