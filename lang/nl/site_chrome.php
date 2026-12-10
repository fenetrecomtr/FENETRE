<?php

/*
| Genel site sayfa kabuğu metinleri: alt sekme çubuğu, arama düğmesi, duyuru bandı, onay (çerez) bandı, iletişim satırları ve
| başlangıç menüsü (`starter`, `starter_pages`). Sütun başlıkları ve telif varsayılanı `site.php` içindeki `chrome` grubundadır;
| dil önerisi metinleri `ds_navigation.php` içindeki `language_suggest` grubundadır.
*/

return [
    'tab_home' => 'Home',
    'tab_more' => 'Meer',

    /* Alt sekme çubuğunun sistem sayfası türüne göre kısa adları (dar hücreye tek satır sığar). */
    'tab_labels' => [
        'product_erp' => 'ERP',
        'product_crm' => 'CRM',
        'modules_index' => 'Modules',
        'pricing' => 'Prijzen',
        'compare' => 'Vergelijk',
        'blog_index' => 'Blog',
        'contact' => 'Contact',
        'about' => 'Over ons',
        'faq' => 'FAQ',
    ],
    'search' => 'Zoeken',
    'announcement' => [
        'label' => 'Mededeling',
        'dismiss' => 'Mededeling sluiten',
    ],
    'consent' => [
        'preferences' => 'Cookievoorkeuren',
        'title' => 'Cookievoorkeuren',
        'description' => 'We gebruiken de cookies die nodig zijn om de site te laten werken; andere cookies worden alleen met uw toestemming geactiveerd.',
        'accept' => 'Accepteren',
        'decline' => 'Weigeren',
        'policy' => 'Cookiebeleid',
    ],
    'contact' => [
        'phone' => 'Telefoon',
        'email' => 'E-mail',
        'address' => 'Adres',
    ],

    /* Boş üst menüye kurulan başlangıç ağacının etiketleri (`StarterMenu`). */
    'starter' => [
        'home' => 'Home',
        'company' => 'Bedrijf',
        'services' => 'Onze diensten',
        'products' => 'Producten',
        'plans' => 'Pakketten',
        'erp' => 'ERP',
        'crm' => 'CRM',
        'erp_crm' => 'ERP/CRM',
        'talk' => 'Praat met ons',
        'references' => 'Referenties',
        'projects' => 'Onze projecten',
        'blog' => 'Blog',
        'contact' => 'Contact',
    ],

    /* Başlangıç ağacının açtığı boş taslak sayfalar. */
    'starter_pages' => [
        'references' => ['title' => 'Referenties', 'slug' => 'referenties'],
        'projects' => ['title' => 'Onze projecten', 'slug' => 'onze-projecten'],
    ],
];
